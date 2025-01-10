<style type="text/css">
  nav {
    font-size: 10pt;
    background: #eee;
    padding: 5px 12px;
    aside {
      float: right;
      color: #888;
    }
    ul {
      display: flex;
      list-style: none;
      margin: 0;
      padding: 0;
      gap: 20px;
      li {
        position: relative;
        &:not(:last-child)::after {
          content: '';
          position: absolute;
          right: -10px;
          top: 0;
          height: 100%;
          width: 1px;
          background-color: #ccc;
        }
      }
    }
  }
</style>

  <nav>
    <aside>
      Validy version <?php include __DIR__.'/assets/validy/VERSION' ?>
    </aside>
    <ul>
      <li><a href="/">開発用</a></li>
      <li><a href="/normal/">通常フォーム</a></li>
      <li><a href="/vue/">Vueフォーム</a></li>
      <li><a href="/uploader/">標準アップローダ</a></li>
      <li><a href="/uploader-kz-file/">kz-fileアップローダ</a></li>
      <li><a href="/test/">test</a></li>
    </ul>
  </nav>
