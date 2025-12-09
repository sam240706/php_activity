<?php
// generate_form.php
function sanitize($v){ return htmlspecialchars(trim($v)); }
function is_name_valid($v){ return preg_match("/^[a-zA-Z\s]+$/", $v); }
function is_mobile_valid($v){ return preg_match("/^[0-9]{10}$/", $v); }

$form_def = [];

// If coming from builder (field arrays present), build $form_def
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['field_label']) && !isset($_POST['submit_form'])) {
    $labels = $_POST['field_label'] ?? [];
    $types  = $_POST['field_type'] ?? [];
    $opts   = $_POST['field_options'] ?? [];
    $reqs   = $_POST['field_required'] ?? [];

    for($i=0;$i<count($labels);$i++){
        $label = sanitize($labels[$i]);
        $type  = $types[$i] ?? 'text';
        $options = array_filter(array_map('trim', explode(',', $opts[$i] ?? '')));
        $required = isset($reqs[$i]) && $reqs[$i]==1 ? true : false;
        $form_def[] = ['label'=>$label,'type'=>$type,'options'=>$options,'required'=>$required];
    }
}
// If coming back after form submission, form_def will be in POST as JSON
elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_def'])) {
    $form_def = json_decode($_POST['form_def'], true);
}

// If form was submitted (user filled the generated form)
$errors = [];
$old = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_form'])) {
    $fdef = json_decode($_POST['form_def'], true);
    foreach($fdef as $i => $f){
        $nameKey = "field_{$i}";
        $value = $_POST[$nameKey] ?? '';
        // sanitize
        if (is_array($value)) {
            $value = array_map('sanitize', $value);
        } else {
            $value = sanitize($value);
        }
        $old[$i] = $value;

        // validation using switch/if-else
        switch($f['type']){
            case 'email':
                if ($f['required'] && $value === '') { $errors[$i] = 'Email required'; break; }
                if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) $errors[$i] = 'Invalid email';
                break;
            case 'number':
                if ($f['required'] && $value === '') { $errors[$i] = 'Number required'; break; }
                if ($value !== '' && !is_numeric($value)) $errors[$i] = 'Must be a number';
                break;
            case 'password':
                if ($f['required'] && $value === '') { $errors[$i]='Password required'; break; }
                if ($value !== '' && strlen($value) < 6) $errors[$i]='Password must be >= 6 chars';
                break;
            case 'dropdown':
                if ($f['required'] && $value === '') { $errors[$i]='Please select an option'; break; }
                break;
            case 'checkbox':
                if ($f['required'] && (empty($value) || (is_array($value) && count($value)===0))) $errors[$i]='Please select at least one';
                break;
            default: // text and others
                // special checks if label mentions name or mobile
                $lowlabel = strtolower($f['label']);
                if ($f['required'] && $value === '') { $errors[$i] = $f['label'].' is required'; break; }
                if ($value !== '') {
                    if (strpos($lowlabel,'name') !== false) {
                        if(!is_name_valid($value)) $errors[$i] = 'Only letters and spaces allowed';
                    }
                    if (strpos($lowlabel,'mobile') !== false || strpos($lowlabel,'phone') !== false) {
                        if(!is_mobile_valid($value)) $errors[$i] = 'Enter a valid 10-digit mobile number';
                    }
                }
                break;
        }
    }

    if (empty($errors)) {
        // store submission
        $entry = ['time'=>date('Y-m-d H:i:s')];
        foreach($fdef as $i=>$f){
            $val = $old[$i] ?? '';
            $entry[$f['label']] = $val;
        }
        $line = json_encode($entry, JSON_UNESCAPED_UNICODE);
        file_put_contents('submissions.txt', $line.PHP_EOL, FILE_APPEND | LOCK_EX);
        $success = true;
    } else {
        $success = false;
        $form_def = $fdef; // preserve
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Generated Form</title>
  <style>
    body{font-family:Arial;max-width:900px;margin:20px auto}
    .field{margin-bottom:12px}
    .error{color:#e74c3c;font-size:13px}
    label{display:block;margin-bottom:6px}
    input[type=text], select{padding:8px;width:60%}
    .btn{padding:8px 12px;background:#2d89ef;color:#fff;border:none;border-radius:6px}
    .success{background:#ecfdf5;border-left:4px solid #10b981;padding:10px;margin-bottom:12px}
    pre{background:#f4f4f4;padding:8px}
  </style>
</head>
<body>
  <h2>Generated Form</h2>

<?php if(!empty($success) && $success): ?>
  <div class="success"><strong>Saved!</strong> Submission stored successfully. <a href="view_submissions.php">View submissions</a></div>
  <a href="index.php" class="btn">Create another form</a>
<?php else: ?>
  <?php if(empty($form_def)){ echo "<p>No fields received. Go back to <a href='index.php'>builder</a>.</p>"; exit; } ?>

  <form method="post">
    <?php
      // embed form_def so submit handler can reuse it
      echo '<input type="hidden" name="form_def" value="'.htmlspecialchars(json_encode($form_def), ENT_QUOTES).'">';
      foreach($form_def as $i=>$f){
        echo '<div class="field">';
        echo '<label>'.$f['label'].($f['required']? ' <span style="color:red">*</span>':'').'</label>';
        $name = "field_{$i}";
        $oldval = $old[$i] ?? '';

        if ($f['type'] === 'dropdown') {
            echo "<select name=\"$name\">";
            echo "<option value=''>-- Select --</option>";
            foreach($f['options'] as $opt) {
                $sel = ($oldval === $opt) ? 'selected' : '';
                echo "<option value=\"".htmlspecialchars($opt)."\" $sel>".htmlspecialchars($opt)."</option>";
            }
            echo "</select>";
        } elseif ($f['type'] === 'checkbox') {
            // multi options -> name[]
            $current = is_array($oldval) ? $oldval : [];
            foreach($f['options'] as $opt) {
                $checked = in_array($opt, $current) ? 'checked' : '';
                echo '<label><input type="checkbox" name="'.$name.'[]" value="'.htmlspecialchars($opt).'" '.$checked.'> '.htmlspecialchars($opt).'</label> ';
            }
        } else {
            $typeAttr = ($f['type'] === 'password') ? 'password' : 'text';
            if ($f['type']==='number') $typeAttr = 'text';
            $val = is_array($oldval) ? '' : htmlspecialchars($oldval);
            echo "<input type=\"$typeAttr\" name=\"$name\" value=\"$val\">";
        }

        if(isset($errors[$i])) echo '<div class="error">'.$errors[$i].'</div>';
        echo '</div>';
      }
    ?>
    <button type="submit" name="submit_form" class="btn">Submit</button>
    <a href="index.php" style="margin-left:10px">Back to builder</a>
  </form>
<?php endif; ?>
</body>
</html>
