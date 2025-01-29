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
      <li><a href="/forms/dev/">開発用</a></li>
      <li><a href="/forms/contact/">お問い合わせ</a></li>
      <li><a href="/forms/vue/">Vue利用</a></li>
      <li><a href="/forms/uploader/">標準アップローダ</a></li>
      <li><a href="/forms/uploader-kz-file/">kz-fileアップローダ</a></li>
      <li><a href="/forms/test/">test</a></li>
    </ul>
  </nav>
