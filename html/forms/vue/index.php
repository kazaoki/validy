<script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
<script>
  window.addEventListener('DOMContentLoaded', ()=>{
    const { createApp } = Vue;
    createApp({
      data() {
        return {
          type: '<?= __VALUED('type') ?>',
          count: <?= __VALUED('count') ?: "''" ?>,
          onamae: <?= json_encode(__VALUED('onamae')) ?>,
          file_tempname: <?= json_encode(__VALUED('file_tempname')) ?>,
          file_filename: <?= json_encode(__VALUED('file_filename')) ?>,
        }
      },
    }).mount('#vue')
  });
</script>
<h2>Vue.JS</h2>
<form action="./forms/vue/confirm.php" method="post" id="vue" enctype="multipart/form-data"
  data-vd="./validy/validy.php?rules=vue"
>
  <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('vue') ?>">
  <table class="bordered">
    <tr>
      <th>タイプ<sup>*</sup></th>
      <td>
        <label><input type="radio" v-model="type" name="type" value="タイプA">タイプA</label><br>
        <label><input type="radio" v-model="type" name="type" value="タイプB">タイプB</label><br>
        <label><input type="radio" v-model="type" name="type" value="タイプC">タイプC</label><br>
      </td>
    </tr>
    <tr>
      <th>申し込み人数<sup>*</sup></th>
      <td>
        <select v-model="count" name="count" @change="e=>e.target.valid()"> <!-- この @change が無いと要素増減時にイベント発火されないケースがある -->
          <option value="">選択してください</option>
          <option value="1">1人</option>
          <option value="2">2人</option>
          <option value="3">3人</option>
          <option value="4">4人</option>
          <option value="5">5人</option>
        </select>
      </td>
    </tr>
    <tr v-for="num in Number(count)" :key="num">
      <th>申込者{{ num }}<sup v-if="1===num">*</sup></th>
      <td>
        <input type="text" :name="`onamae[${num}]`" :value="onamae[num]"><br>
        <div :data-vd-error="`onamae[${num}]`"></div>
        <input type="file" :name="`file[${num}]`"><br>
        <input type="hidden" :name="`file_tempname[${num}]`" :value="file_tempname[num]">
        <input type="hidden" :name="`file_filename[${num}]`" :value="file_filename[num]">
        <div><small>（一時アップファイル：{{file_filename[num]}} <code>{{file_tempname[num]}}</code>）</small></div>
      </td>
    </tr>
  </table>
  <button>確認する &raquo;</button>
</form>
