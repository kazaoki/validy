
/**
 * 基本設定（細かい設定は docker-compose.yml.eta, docker-compose.override.yml, 各サービスの設定ファイルにて）
 */

export default {

  // Prefix for container names
  project_name: 'lampy-vd2-test',

  // Other config load (no recursion)
  includes: ['config.base.js'],

  // Services
  services: {

    // httpd
    httpd: {
      image: 'kazaoki/lampy-httpd:latest',
      build: 'web/httpd/Dockerfile', // ↑ imageが存在しない場合または `lp build` にて強制ビルド可能
      mounts: [
        '../html:/var/www/html',
        // '../html:/home/user1/public_html',
      ],
      // enable_mutagen: true,
      // enable_ssi: true,
      start_maildev: true,
    //   start_adminer: true,
    },

    // PHP
    php: {
      version: '8.3.10', // 指定可能な version はここから探す → https://hub.docker.com/_/php/tags?name=-fpm-alpine
      image: 'kazaoki/php:{PHP_VERSION}-fpm-alpine',
      build: 'web/php/Dockerfile', // ↑ imageが存在しない場合または `lp build` にて強制ビルド可能

    //   // for 5.4
    //   version: '5.4', // 指定可能な version はここから探す → https://hub.docker.com/_/php/tags?name=-fpm-alpine
    //   image: 'kazaoki/php:{PHP_VERSION}-fpm', // 5.4-fpm はalpine版が公式配布されていなのでdebian版です（625MB!）
    //   build: 'web/php/Dockerfile-5.4',

      mounts: 'SAME_HTTPD',
      // run_on_html: true,
      start_display_error: true,
      start_xdebug: true, // PHP7.1までは Xdebug2、それ以降は Xdebug3
    },

    // // MySQL
    // mysql: {
    //   image: 'mysql:8.1',
    //   // image: 'mariadb:latest',
    //   hosts: [
    //     // 'lampy.db',
    //   ],
    //   ports: [
    //     '3306:3306',
    //   ],
    //   enable_localhost: true, // php から localhost で接続可能に（1つの MySQL サービスにしか設定できない）
    //   // locked: true,
    //   // query_log: true,
    //   // query_cache: true,
    //   accounts: [
    //     {
    //       name: 'sample',
    //       user: 'user',
    //       pass: 'pass',
    //       dump: 'dump.sql', // 拡張子は ~.sql または ~.sql.gz
    //     },
    //   ],
    // },

    // PostgreSQL
    // ref: config.base.js
  },

  // Legacy support for Lampman
  // with_lampman_mode: Deno.env.get('LAMPY_MODE'),

  // Environment for docker dompose command
  // envs: {
  // },

  /**
   * カスタムコマンド
   * type: 'message',       ... メッセージ出力
   *       'toast',         ... トースト出力
   *       'open',          ... URLやファイルを開く
   *       'cmd_container', ... コンテナでコマンドを実行
   *       'cmd_host',      ... ホストでコマンドを実行
   *       'lp',            ... lpコマンドを指定して実行する
   *       'code',          ... TS/JSコードの実行
   *       'multi',         ... カスタムコマンドを順に実行
   * help: ヘルプメッセージ(falseで非表示)
   * args: タイプごとの引数
   * ※サンプルは config.base.js を参照
   */
  custom_commands: {
    'open_site': {
      type: 'open',
      help: 'メインサイトを開く',
      args: [
        'https://localhost',
        {app: ['chrome', '--auto-open-devtools-for-tabs']}, // 開発者モード
      ],
    },
    'open_site_contact': {
      type: 'open',
      help: '汎用問い合わせフォームを開く',
      args: [
        'https://localhost/contact.php',
        {app: ['chrome', '--auto-open-devtools-for-tabs']}, // 開発者モード
      ],
    },
    'open_maildev': {
      type: 'open',
      help: 'Maildevを開く',
      args: [
        'https://localhost:9981',
      ],
    },
    'watch': {
      type: 'lp',
      help: 'PHPのログを監視する',
      args: ['logs', 'php', 'httpd'],
    },
    'test': {
      type: 'cmd_host',
      help: 'playwright test by chrome',
      args: 'windows'===Deno.build.os
        ? ['cmd', '/c', 'node', 'node_modules/@playwright/test/cli.js', 'test']
        : ['node', 'node_modules/@playwright/test/cli.js', 'test'],
    },
    'test-headed': {
      type: 'cmd_host',
      help: 'playwright test by chrome (headed)',
      args: 'windows'===Deno.build.os
        ? ['cmd', '/c', 'node', 'node_modules/@playwright/test/cli.js', 'test', '--headed']
        : ['node', 'node_modules/@playwright/test/cli.js', 'test', '--headed'],
    },
    'test-ui': {
      type: 'cmd_host',
      help: 'playwright test ui mode',
      args: 'windows'===Deno.build.os
        ? ['cmd', '/c', 'node', 'node_modules/@playwright/test/cli.js', 'test', '--ui']
        : ['node', 'node_modules/@playwright/test/cli.js', 'test', '--ui'],
    },
  },

  // 起動完了時に実行するカスタムコマンド
  on_upped: [
    'open_site',
    'open_site_contact',
    // 'open_maildev',
    'watch'
  ],

}
