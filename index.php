<?php
// index.php
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Dynamic Form Builder</title>
  <style>
    body{font-family:Arial;max-width:900px;margin:20px auto;padding:10px}
    .row{display:flex;gap:8px;margin-bottom:8px;align-items:center}
    input[type=text], select{padding:6px}
    .small{width:120px}
    .btn{padding:8px 12px;margin:6px;background:#2d89ef;color:#fff;border:none;border-radius:6px;cursor:pointer}
    .danger{background:#e74c3c}
    .note{font-size:13px;color:#666}
  </style>
</head>
<body>
  <h2>Dynamic Form Builder</h2>
  <p class="note">Add fields and click "Generate Form". For dropdown/checkbox, provide comma-separated options (e.g. Option 1,Option 2).</p>

  <form id="builderForm" method="post" action="generate_form.php" onsubmit="prepareHiddenRequired()">
    <div id="fields"></div>

    <button type="button" class="btn" onclick="addField()">+ Add field</button>
    <button type="submit" class="btn">Generate Form</button>
  </form>

<script>
let fieldCount = 0;
function addField(label='', type='text', options='', required=false){
  const wrapper = document.createElement('div');
  wrapper.className = 'row';
  wrapper.dataset.index = fieldCount;
  wrapper.innerHTML = `
    <input type="text" name="field_label[]" placeholder="Label (e.g. First Name)" value="${label}" required class="small">
    <select name="field_type[]" onchange="toggleOptions(this)" class="small">
      <option value="text"${type==='text'?' selected':''}>Text</option>
      <option value="email"${type==='email'?' selected':''}>Email</option>
      <option value="password"${type==='password'?' selected':''}>Password</option>
      <option value="number"${type==='number'?' selected':''}>Number</option>
      <option value="dropdown"${type==='dropdown'?' selected':''}>Dropdown</option>
      <option value="checkbox"${type==='checkbox'?' selected':''}>Checkbox (multi)</option>
    </select>
    <input type="text" name="field_options[]" placeholder="Options (comma-separated)" value="${options}" class="small" style="display:${(type==='dropdown'||type==='checkbox')?'inline-block':'none'}">
    <label style="font-size:13px">
      <input type="checkbox" class="reqCheck"> Required
    </label>
    <input type="hidden" name="field_required[]" value="${required?1:0}">
    <button type="button" onclick="removeField(this)" class="btn danger">Remove</button>
  `;
  document.getElementById('fields').appendChild(wrapper);
  fieldCount++;
}

function removeField(btn){
  btn.closest('.row').remove();
}

function toggleOptions(select){
  const options = select.parentElement.querySelector('input[name="field_options[]"]');
  if(select.value==='dropdown' || select.value==='checkbox') options.style.display='inline-block';
  else options.style.display='none';
}

function prepareHiddenRequired(){
  // copy checkbox states into hidden inputs field_required[]
  const rows = document.querySelectorAll('#fields .row');
  rows.forEach(row=>{
    const chk = row.querySelector('.reqCheck');
    const hidden = row.querySelector('input[name="field_required[]"]');
    hidden.value = chk.checked ? 1 : 0;
  });
}

// add one default field
addField('Full Name','text','','1');
</script>
</body>
</html>
