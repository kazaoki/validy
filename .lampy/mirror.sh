#!/bin/sh
#
# rclone によるミラーリングダウンロード
# =============================================================================
# 接続情報と対象フォルダは lp mirror（src/sub-commands/mirror.ts）が
# 環境変数で渡す。絞り込み・除外ルールは mirror-filter.txt に書く。
# 実行イメージは rclone/rclone（ENTRYPOINT が rclone なので、
# mirror.ts 側で --entrypoint '' を指定して sh で実行する）。
# =============================================================================

# Remote directory (env override: REMOTE_DIRECTORY)
REMOTE_DIRECTORY=${REMOTE_DIRECTORY:-/html}

# Local directory (as httpd container mount volumes, env override: LOCAL_DIRECTORY)
LOCAL_DIRECTORY=${LOCAL_DIRECTORY:-/WORKING/html}

# Filter file (mounted by lp mirror)
FILTER_FILE=${FILTER_FILE:-/mirror-filter.txt}

# information show
printf '\n'
DRYRUN_FLAG=""
if [ "${DRYRUN:-0}" = "1" ]; then
  DRYRUN_FLAG="--dry-run"
  printf '\033[1;33m=== ドライラン ===\033[0m\n\n'
fi

# デバッグログ（env override: MIRROR_FTP_DEBUG=on）
# -vv --dump headers で FTP コマンドのやり取りを記録する。
# --dump auth を付けない限りパスワードはマスクされる。
# ログは /WORKING/mirror-debug.log（ホスト側 working 直下）に出力し、
# 進捗表示 -P はログを汚すため止める。
DEBUG_FLAGS=""
PROGRESS_FLAG="-P"
# 一覧と比較を終えてから転送する（env override: MIRROR_FTP_CHECK_FIRST=on）
# 同時接続数に厳しいサーバー（Zenlogic 等）で、転送と一覧のデータ接続が
# 重なった瞬間に切られる問題への対策。転送開始まで一覧の分だけ待つ。
CHECK_FIRST_FLAG=""
if [ "$MIRROR_FTP_CHECK_FIRST" = "on" ]; then
  CHECK_FIRST_FLAG="--check-first"
fi
if [ "$MIRROR_FTP_DEBUG" = "on" ]; then
  DEBUG_FLAGS="-vv --dump headers --log-file /WORKING/mirror-debug.log"
  PROGRESS_FLAG=""
  printf '\033[1;33m=== デバッグログ有効: mirror-debug.log ===\033[0m\n\n'
fi
if [ "$MIRROR_USE_SFTP" = "1" ]; then
  printf 'SFTP account: \033[1m%s\033[0m\n\n' "${MIRROR_ACCOUNT:-1}"
  printf 'SFTP remote host: \033[1m%s\033[0m\n\n' "$MIRROR_SFTP_HOST"
else
  printf 'FTP account: \033[1m%s\033[0m\n\n' "${MIRROR_ACCOUNT:-1}"
  printf 'FTP remote host: \033[1m%s\033[0m\n\n' "$MIRROR_FTP_HOST"
fi
if [ "$MIRROR_FTP_SECURE" = "FTPS" ]; then
  if [ "$MIRROR_FTP_PORT" = "990" ]; then FTPS_MODE=implicit; else FTPS_MODE=explicit; fi
  printf 'FTPS: \033[1m%s\033[0m\n\n' "$FTPS_MODE"
fi
printf '[LOCAL]%s  \033[1;33m◀\033[0m  [REMOTE]%s\n\n' "$LOCAL_DIRECTORY" "$REMOTE_DIRECTORY"

# フィルタファイルがなければ止める（docker run -v は存在しないファイルを
# ディレクトリとして作ってしまうため、lp mirror 側でも事前チェックしている）
if [ ! -f "$FILTER_FILE" ]; then
  printf '\033[1;31m%s がありません。lp update で更新するか、.lampy に mirror-filter.txt を置いてください。\033[0m\n' "$FILTER_FILE" >&2
  exit 1
fi

# 接続方法（FTP / SFTP）の切り替え。
# SFTP は lp mirror が MIRROR_USE_SFTP=1 と MIRROR_SFTP_* を渡す。
# 認証は、鍵ファイルがあれば鍵、無ければパスワード。
# パスワードは obscure 済みの値を要求するため、ここで変換する
# (rclone.org/ftp: "Input to this must be obscured - see rclone obscure")。
# Shift_JIS サーバーのときは、rclone のエンコーダにファイル名の
# バイト列を置き換えさせない。既定では無効な UTF-8 バイトが
# U+FFFD に置き換わり、元の SJIS バイトが失われて convmv では
# 直せなくなる（例：静的html → �ÓIhtml）。そのため Raw にする。
if [ "$MIRROR_USE_SFTP" = "1" ]; then
  BACKEND="sftp"
  if [ -n "$MIRROR_SFTP_KEY_FILE" ]; then
    AUTH_ARG="--sftp-key-file=$MIRROR_SFTP_KEY_FILE"
  elif [ -n "$MIRROR_FTP_PASS" ]; then
    AUTH_ARG="--sftp-pass=$(rclone obscure "$MIRROR_FTP_PASS")"
  else
    AUTH_ARG=""
  fi
  CONN_FLAGS="--sftp-host=$MIRROR_SFTP_HOST --sftp-user=$MIRROR_SFTP_USER --sftp-port=$MIRROR_SFTP_PORT"
  if [ "$MIRROR_FTP_CHARSET_IS_SJIS" = "on" ]; then
    # --sftp-encoding は rclone の版によって存在しないため付けない
    ENCODING_FLAGS="--local-encoding Raw"
  else
    ENCODING_FLAGS=""
  fi
else
  BACKEND="ftp"
  if [ -n "$MIRROR_FTP_PASS" ]; then
    AUTH_ARG="--ftp-pass=$(rclone obscure "$MIRROR_FTP_PASS")"
  else
    AUTH_ARG=""
  fi
  CONN_FLAGS="--ftp-host=$MIRROR_FTP_HOST --ftp-user=$MIRROR_FTP_USER"
  if [ "$MIRROR_FTP_CHARSET_IS_SJIS" = "on" ]; then
    ENCODING_FLAGS="--ftp-encoding Raw --local-encoding Raw --ftp-disable-utf8"
  else
    ENCODING_FLAGS=""
  fi
fi

# 同時転送数（env override: MIRROR_FTP_TRANSFERS。既定 3）
TRANSFERS=${MIRROR_FTP_TRANSFERS:-3}
case "$TRANSFERS" in
  ''|*[!0-9]*|0)
    printf '\033[1;33mMIRROR_FTP_TRANSFERS=%s が不正のため、同時転送数 3 を使います。\033[0m\n' "$TRANSFERS"
    TRANSFERS=3
    ;;
esac

# 確認用（チェック）の並列数（env override: MIRROR_FTP_CHECKERS。既定 1）
# rclone の既定は 8 で、転送数と合わせると開始直後に接続が増えすぎ、
# 共有サーバー（Xserver は 10）の同時接続上限を超えたり、接続の
# 出入りが激しくてサーバーに弾かれたりする。既定は最小の 1 に抑える。
CHECKERS=${MIRROR_FTP_CHECKERS:-1}
case "$CHECKERS" in
  ''|*[!0-9]*|0)
    printf '\033[1;33mMIRROR_FTP_CHECKERS=%s が不正のため、確認の並列数 1 を使います。\033[0m\n' "$CHECKERS"
    CHECKERS=1
    ;;
esac

# ポート（env override: MIRROR_FTP_PORT）
# 未指定は 21。FTPS で 990 を指定すると暗黙的FTPSになる。
FTP_PORT=${MIRROR_FTP_PORT:-21}
case "$FTP_PORT" in
  *[!0-9]*|0)
    printf '\033[1;33mMIRROR_FTP_PORT=%s が不正のため、ポート 21 を使います。\033[0m\n' "$FTP_PORT"
    FTP_PORT=21
    ;;
esac

# FTPS（env override: MIRROR_FTP_SECURE=FTPS）
# ポート 990 なら implicit（接続直後から TLS）、それ以外は explicit
# （AUTH TLS。Xserver 等の共有サーバーはこれが一般的）。
# 証明書は接続先ホスト名と合わないことが多いため検証しない
# （パスワードやデータの暗号化自体は効く）。
# --ftp-port は FTP/FTPS のときだけ渡す（SFTP では --sftp-port 側）
FTP_PORT_FLAG=""
if [ "$BACKEND" = "ftp" ]; then
  FTP_PORT_FLAG="--ftp-port=$FTP_PORT"
fi

# 接続まわりの調整（FTP/FTPS のみ）。接続数に厳しいサーバー
# （Zenlogic 等）で、サーバーに切られた接続を再利用して
# LIST で EOF になる問題への対策:
# - --ftp-concurrency: 同時接続数の上限。公式推奨どおり
#   transfers + checkers + 1（これ未満はデッドロックの恐れ）
# --ftp-idle-timeout 1s: アイドル接続を早めに捨てる。サーバーに
# 切られた接続をプールから掴むと EOF リトライになり、rclone の
# pacer が待ち時間を上限 2 秒まで増やして全体が極端に遅くなるため、
# ログインし直しの方が速い。
# MLSD は有効のままにする（無効化すると LIST 経由で PASV の
# EOF リトライが増えたため）。
FTP_TUNING_FLAGS=""
if [ "$BACKEND" = "ftp" ]; then
  FTP_TUNING_FLAGS="--ftp-concurrency $((TRANSFERS + CHECKERS + 1)) --ftp-idle-timeout 1s"
fi

TLS_FLAGS=""
if [ "$MIRROR_FTP_SECURE" = "FTPS" ]; then
  if [ "$FTP_PORT" = "990" ]; then
    TLS_FLAGS="--ftp-tls --ftp-no-check-certificate"
  else
    TLS_FLAGS="--ftp-explicit-tls --ftp-no-check-certificate"
  fi
fi

# convmv の用意（無ければインストール）。種まきと変換の両方で使う。
ensure_convmv() {
  if ! command -v convmv >/dev/null 2>&1; then
    printf 'convmv がないためインストールします…\n'
    # 1) 念のため apk の convmv を試す（将来リポジトリに入る可能性に備えて）
    apk_err=$(apk add --no-cache convmv 2>&1)
    if ! command -v convmv >/dev/null 2>&1; then
      # 2) apk にないので、perl + 公式 tarball から入れる
      printf 'apk には convmv がないため、tarball からインストールします…\n'
      perl_err=$(apk add --no-cache perl 2>&1)
      tmpdir=$(mktemp -d)
      if command -v perl >/dev/null 2>&1 \
        && wget -q -O "$tmpdir/convmv.tar.gz" https://www.j3e.de/linux/convmv/convmv-2.05.tar.gz \
        && tar -xzf "$tmpdir/convmv.tar.gz" -C "$tmpdir" \
        && cp "$tmpdir/convmv-2.05/convmv" /usr/local/bin/convmv \
        && chmod +x /usr/local/bin/convmv \
        && command -v convmv >/dev/null 2>&1; then
        printf 'convmv を tarball からインストールしました。\n'
      else
        printf '\033[1;33mconvmv をインストールできませんでした。ファイル名の変換をスキップします。\033[0m\n'
        printf '%s\n' "$apk_err"
        [ -n "$perl_err" ] && printf '%s\n' "$perl_err"
      fi
      [ -n "$tmpdir" ] && rm -rf "$tmpdir"
    fi
  fi
}

# convmv 実行。変換したものは表示し、"Skipping, already UTF-8" の
# 大量表示だけ落とす。終了コードは convmv のものを返す。
run_convmv() {
  convmv_log=$(mktemp)
  convmv "$@" > "$convmv_log" 2>&1
  convmv_status=$?
  grep -v '^Skipping' "$convmv_log" | grep -v "doesn't cover all needed characters" || true
  replaced_count=$(grep -c "doesn't cover all needed characters" "$convmv_log" || true)
  if [ "$replaced_count" -gt 0 ]; then
    printf 'cp932 にない文字を含むため置換したファイル名: %s件（同期で正しい名前が落とされます）\n' "$replaced_count"
  fi
  rm -f "$convmv_log"
  return $convmv_status
}

# Shift_JIS サーバーのとき（ドライラン以外）は、Windows の共有フォルダに
# 生の SJIS 名を直接書かせない。NTFS は UTF-16 しか持てないため、
# Docker の共有経由で書くと無効なバイトが U+FFFD に置き換わり、
# convmv では直せなくなる。まずコンテナ内の Linux 領域に落とし、
# そこで convmv してから、UTF-8 名で本番の場所へ移す。
STAGE_DIR=""
SYNC_DEST="$LOCAL_DIRECTORY"
if [ "$MIRROR_FTP_CHARSET_IS_SJIS" = "on" ] && [ "${DRYRUN:-0}" != "1" ]; then
  # ステージングはコンテナ内の一時領域。コンテナと一緒に消える。
  STAGE_DIR=$(mktemp -d /tmp/mirror-stage.XXXXXX) || exit 1
  trap '[ -n "$STAGE_DIR" ] && rm -rf "$STAGE_DIR"' EXIT
  SYNC_DEST="$STAGE_DIR"
  # ローカルの UTF-8 名ファイルをコピーして SJIS 名に戻し、差分判定の
  # 変換表は cp932（Windows版 Shift_JIS）。～ － ① 髙 等は厳密な
  # shiftjis 表に無く、変換が止まってしまうため。
  # 種にする。これで毎回全件ダウンロードにならず、差分だけが転送対象になる。
  if [ -d "$LOCAL_DIRECTORY" ] && [ -n "$(ls -A "$LOCAL_DIRECTORY" 2>/dev/null)" ]; then
    printf 'ローカルからステージングへコピーして差分判定の種にします…\n'
    rclone copy \
      --config /dev/null \
      -P \
      --transfers "$TRANSFERS" \
      "$LOCAL_DIRECTORY" "$STAGE_DIR"
    ensure_convmv
    if command -v convmv >/dev/null 2>&1; then
      # cp932 にない文字は置換して続行する。置換分は同期で正しい名前が
      # 落とされるため、convmv の終了コードが非0でもエラー扱いしない。
      run_convmv -f utf-8 -t cp932 -r --notest --replace "$STAGE_DIR" || true
    fi
  fi
fi

# rclone の設定ファイルは使わない（接続情報は全部フラグで渡す）。
# --config /dev/null で「設定ファイルが無い」NOTICE を出さない
# タイムアウトは短めにする。サーバーに接続を切られたとき（EOF / broken pipe）、
# rclone 既定の IO タイムアウト 5 分のままだと、死んだ接続を掴んだまま
# 何十分も固まったように見える。60 秒無通信なら見切ってリトライする。
rclone sync \
  --config /dev/null \
  $PROGRESS_FLAG \
  $DEBUG_FLAGS \
  --filter-from "$FILTER_FILE" \
  --transfers "$TRANSFERS" \
  --checkers "$CHECKERS" \
  $CHECK_FIRST_FLAG \
  --timeout 60s \
  --contimeout 15s \
  --retries 5 \
  --retries-sleep 5s \
  $DRYRUN_FLAG \
  $AUTH_ARG \
  $TLS_FLAGS \
  $ENCODING_FLAGS \
  $CONN_FLAGS \
  $FTP_PORT_FLAG \
  $FTP_TUNING_FLAGS \
  ":$BACKEND:$REMOTE_DIRECTORY" "$SYNC_DEST"
SYNC_STATUS=$?

# ファイル名の文字コード変換（MIRROR_FTP_CHARSET_IS_SJIS=on のときだけ）。
# ステージング時はコンテナ内の Linux 領域に生の SJIS バイトで落ちて
# いるため、ここで convmv が UTF-8 に変換できる。ステージングしない
# 場合（ドライラン時など）は変換対象が $LOCAL_DIRECTORY になる。
# convmv が UTF-8 済みの名前はスキップするため、混在していても安全。
# ドライラン時は変換しない。同期失敗時も、落とせた分を届けるため変換する。
# convmv は Alpine の公式リポジトリにないため、apk では入らない。
# そのため perl を apk で入れて、公式 tarball から convmv を入れる。
if [ "${DRYRUN:-0}" != "1" ] && [ "$MIRROR_FTP_CHARSET_IS_SJIS" = "on" ]; then
  ensure_convmv
  if command -v convmv >/dev/null 2>&1; then
    printf 'ファイル名を Shift_JIS から UTF-8 に変換します…\n'
    run_convmv -f cp932 -t utf-8 -r --notest "$SYNC_DEST" || printf '\033[1;33mファイル名の変換でエラーがありました。\033[0m\n'
  fi
fi

# ステージングした場合は、UTF-8 に変換済みの名前で本番の場所へ移す。
# Windows の共有フォルダには UTF-8 名だけが届くため、置き換えは起きない。
# （フィルタは一段目の同期で適用済みのため、ここでは付けない）
if [ -n "$STAGE_DIR" ]; then
  if [ "$SYNC_STATUS" -eq 0 ]; then
    rclone sync \
      --config /dev/null \
      -P \
      --transfers "$TRANSFERS" \
      "$STAGE_DIR" "$LOCAL_DIRECTORY"
    SYNC_STATUS=$?
  else
    # 同期失敗時も落とせた分は届ける。ただし一覧取得に失敗した
    # ディレクトリ配下が欠けている可能性があるため、削除はしない
    # （sync ではなく copy）。終了コードは元の失敗のままにする。
    printf '\033[1;33m同期に失敗しましたが、ダウンロードできた分をローカルへコピーします（削除はしません）。\033[0m\n'
    rclone copy \
      --config /dev/null \
      -P \
      --transfers "$TRANSFERS" \
      "$STAGE_DIR" "$LOCAL_DIRECTORY"
  fi
fi

exit $SYNC_STATUS
