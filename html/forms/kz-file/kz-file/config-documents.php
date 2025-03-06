<?php

return
[
	// 一時アップロードtmp設定：/tmp/(tmp_under_dir)/(tmp_prefix)(tmpfile)/
	// 'temp_under_dir' => '', // 未指定の場合 'kz-file'
	// 'temp_prefix' => '',

	// 一時アップロード時、画像ファイルの場合に指定サイズ内にリサイズする（リサイズ時の品質指定も可能）
	// 'max_width'    => 1024,
	// 'max_height'   => 1024,
	// 'jpg_quality'  => -1, // 0～100：-1=デフォルト(=75)
	// 'png_quality'  => -1, // 0～9：-1=デフォルト(=6)
	// 'webp_quality' => -1, // 0～100：-1=デフォルト(=80)

	// // 拡張子制限
	'accept' => ['xls', 'xlsx', 'doc', 'docx', 'pdf'],

	// // ファイルサイズ制限（MB）
	'max_filesize' => 10,

	// アップロードファイル数
	// 'min_files_number' => 1,
	'max_files_number' => 3,
];
