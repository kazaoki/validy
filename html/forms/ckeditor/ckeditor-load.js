
const __SYSTEM__ = '/forms/ckeditor/';

window.addEventListener('DOMContentLoaded', function()
{
	if('undefined'===typeof CKEDITOR) return;

	document.querySelectorAll('[data-ckeditor]').forEach(target=>{

		// 本文用（色、太字、画像アップロードなど）
		if ('content'===target.getAttribute('data-ckeditor')) {

			let cke = CKEDITOR.replace(target, {
				allowedContent: true,
	
				enterMode: CKEDITOR.ENTER_BR,
				shiftEnterMode: CKEDITOR.ENTER_P,
	
				// width: 600,
				height: 200,
	
				// editor content css
				// contentsCss: __SYSTEM__+'/assets/css/add-ckeditor.css?20250213-01',
				// bodyClass: 'newsDetail',
				// bodyId: 'pageCommon',
	
				// style set
				// stylesSet: 'my_styles',
	
				stylesSet: [
					// { name: 'リード文', element: 'p', attributes: { class: 'p-txtUnit__txt' } },
					{ name: '文章(p)', element: 'p' },
					{ name: '小見出し(h4)', element: 'h4' },
				],
	
				font_names: 'ＭＳ Ｐゴシック;ＭＳ Ｐ明朝;ＭＳ ゴシック;ＭＳ 明朝;游ゴシック;游明朝;',
	
				// // icons
				// toolbarGroups: [
				// 	// { name: 'styles', groups: ['styles'] },
				// 	// { name: 'clipboard',   groups: [ 'clipboard', 'undo' ] },
				// 	// { name: 'editing',     groups: [ 'find', 'selection', 'spellchecker', 'editing' ] },
				// 	// { name: 'forms',       groups: [ 'forms' ] },
				// 	{ name: 'basicstyles', groups: ['basicstyles', 'cleanup'] },
				// 	{ name: 'colors', groups: ['colors'] },
				// 	// { name: 'paragraph',   groups: [ 'list', 'indent', 'blocks', 'align', 'bidi', 'paragraph' ] },
				// 	{ name: 'links', groups: ['links'] },
				// 	{ name: 'insert', groups: ['insert'] },
				// 	// { name: 'tools',       groups: [ 'tools' ] },
				// 	// { name: 'others',      groups: [ 'others' ] },
				// 	// { name: 'about',       groups: [ 'about' ] },
				// 	{ name: 'document', groups: ['mode', 'document', 'doctools'] }
				// ],
	
				toolbar: [
					['Styles', 'FontSize'],
					// ['Styles', 'Font', 'FontSize'],
					['Bold', 'Underline', 'Strike', 'RemoveFormat'],
					// ['JustifyLeft', 'JustifyCenter', 'JustifyRight'],
					['TextColor', 'BGColor'],
					['BulletedList', 'NumberedList'],
					['Link', 'Unlink'],
					['Image'],
					// ['Image', 'Table'],
					['Source'],
				],
	
				removeButtons: 'Templates,Save,NewPage,Preview,Print,Cut,Undo,Redo,Copy,Paste,PasteText,PasteFromWord,Find,SelectAll,Scayt,Replace,Form,Checkbox,Radio,TextField,Textarea,Select,Button,ImageButton,HiddenField,Subscript,Superscript,CopyFormatting,Outdent,Indent,Blockquote,CreateDiv,BidiLtr,BidiRtl,Language,Anchor,Flash,HorizontalRule,Smiley,SpecialChar,PageBreak,Iframe,Format,ShowBlocks,Maximize,About',
	
				// for KCFinder
				filebrowserBrowseUrl:      __SYSTEM__+'/kcfinder/browse.php?type=files',
				filebrowserImageBrowseUrl: __SYSTEM__+'/kcfinder/browse.php?type=images',
				filebrowserFlashBrowseUrl: __SYSTEM__+'/kcfinder/browse.php?type=flash',
				filebrowserUploadUrl:      __SYSTEM__+'/kcfinder/upload.php?type=files',
				filebrowserImageUploadUrl: __SYSTEM__+'/kcfinder/upload.php?type=images',
				filebrowserFlashUploadUrl: __SYSTEM__+'/kcfinder/upload.php?type=flash',
				filebrowserUploadMethod:   'form',
	
				// plugins
				extraPlugins: 'autogrow,widget,lineutils,image2,justify,colorbutton,font',
				removePlugins: 'image',
	
				// plugin: Auto Grow
				// autoGrow_minHeight: 300,
				autoGrow_maxHeight: 500,
				autoGrow_bottomSpace: 50,
	
				// templates
				templates: 'default',
			});

			// フォーカスアウト時に自動的に Validy を実行するイベントを登録
			cke.on('blur', function() {
				this.updateElement();
				this.element.$.closest('form').validy.valid(this.name);
			});
		}
	});

});
