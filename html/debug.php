    <style type="text/css">
      .debug {
        position: fixed;
        right: 10px;
        bottom: 10px;
        text-align: right;
        textarea {
          max-width: 50vw;
          max-height: 300px;
          min-width: 100px;
          min-height: 100px;
          width: 100vw;
          height: 100vh;
          font-size: 9pt;
          white-space: pre;
          padding: 5px 7px;
          box-sizing: border-box;
          color: #1f3;
          border: solid 1px #888;
          border-radius: 5px;
          background: #123c;
          backdrop-filter: blur(2px);
        }
      }
    </style>
    <div class="debug">
      <textarea readonly>$_FORM = <?= var_dump(@$_FORM) ?></textarea>
    </div>
