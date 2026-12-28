@extends('themes.default1.installer.layout.installer')

@section('environment')
active
@stop



@section('content')
<div id="no-js">
   <noscript>
        <meta http-equiv="refresh" content="0; URL=JavaScript-disabled">
        <style type="text/css">#form-content {display: none;}</style>
    </noscript>
</div>
    
<div id="form-content">
<center><h1>Vérification du serveur</h1></center>
         @if (Session::has('fail_to_change'))
           <div class="woocommerce-message woocommerce-tracker" >
                <p id="fail">{!!Session::get('fail_to_change')!!}</p>
            </div>
         @endif
<?php
$libelles = ['Ok' => 'OK', 'Warning' => 'Attention', 'Error' => 'Erreur'];
define('STATUS_OK', 'Ok');
define('STATUS_WARNING', 'Warning');
define('STATUS_ERROR', 'Error');
class TestResult {
    var $message;
    var $status;

    function __construct($message, $status = STATUS_OK) {
        $this->message = $message;
        $this->status = $status;
    }
}
?>

<div id="wrapper">
    <p>Cette page vérifie que le serveur peut faire fonctionner FoveaDesk.</p>
    <p>JavaScript doit être activé dans votre navigateur.</p>
     <?php

function validate_php(&$results) {
    if (version_compare(PHP_VERSION, '8.1') != 1) {
        $results[] = new TestResult('FoveaDesk demande PHP 8.1 ou plus récent (8.2 conseillé). Version actuelle : ' . PHP_VERSION, STATUS_ERROR);
        return false;
    } else {
        $results[] = new TestResult('Version de PHP : ' . PHP_VERSION, STATUS_OK);
        return true;
    } // if
} // validate_php

/**
 * Convert filesize value from php.ini to bytes
 *
 * Convert PHP config value (2M, 8M, 200K...) to bytes. This function was taken  from PHP documentation. $val is string
 * value that need to be converted
 *
 * @param string $val
 * @return integer
 */
function php_config_value_to_bytes($val) {
    $val = trim($val);
    $last = strtolower($val[strlen($val) - 1]);
    $val = (integer)$val;
    switch ($last) {
        // The 'G' modifier is available since PHP 5.1.0
        case 'g':
            $val *= 1024;
        case 'm':
            $val *= 1024;
        case 'k':
            $val *= 1024;
    } // if

    return (integer) $val;
} // php_config_value_to_bytes

/**
 * to check file permissions 
 *
 */
function checkFilePermission(&$results)
{
    $path2 = base_path().DIRECTORY_SEPARATOR.'storage';
    $f2 = substr(sprintf("%o",fileperms($path2)),-3);
    if (file_exists(base_path() . DIRECTORY_SEPARATOR . "example.env")) {
        $path1 = base_path().DIRECTORY_SEPARATOR.'example.env';
        $f1 = substr(sprintf("%o",fileperms($path1)),-3);
    } else {
        $f1 = '644';
    }
    if( $f1 >= '644' && $f2 >= '755') {
        $results[] = new TestResult('Droits des fichiers corrects', STATUS_OK);
        return true;
    } else {
        if(isset($path1)){
        $results[] = new TestResult('Droits insuffisants.<ul><b>Droits à donner sur ces fichiers</b><li>'.$path1.'&nbsp;: 644</li><li>'.$path2.'&nbsp;: 755</li></ul><br/>Changez-les sur le serveur, ou <a href="change-file-permission">essayez automatiquement</a>.', STATUS_ERROR);
        } else {
            $results[] = new TestResult('Droits insuffisants.<ul><b>Droits à donner : 755</b><li>'.$path2.'</li></ul><br/>Changez-les sur le serveur, ou <a href="change-file-permission">essayez automatiquement</a>.', STATUS_ERROR);
        }
        return false;
    }
}

/**
 * Validate memory limit
 *
 * @param array $result
 */
function validate_memory_limit(&$results) {
    $memory_limit = php_config_value_to_bytes(ini_get('memory_limit'));

    $formatted_memory_limit = $memory_limit === -1 ? 'illimitée' : format_file_size($memory_limit);

    if ($memory_limit === -1 || $memory_limit >= 67108864) {
        $results[] = new TestResult('Mémoire autorisée pour PHP : ' . $formatted_memory_limit, STATUS_OK);
        return true;
    } else {
        $results[] = new TestResult('Mémoire insuffisante : il faut au moins 64 Mo, le réglage actuel est ' . $formatted_memory_limit, STATUS_ERROR);
        return false;
    } // if
} // validate_memory_limit

/**
 * Format filesize
 *
 * @param string $value
 * @return string
 */
function format_file_size($value) {
    $data = [
        ' To' => 1099511627776,
        ' Go' => 1073741824,
        ' Mo' => 1048576,
        ' ko' => 1024,
    ];

    // commented because of integer overflow on 32bit sistems
    // http://php.net/manual/en/language.types.integer.php#language.types.integer.overflow
    // $value = (integer) $value;
    foreach ($data as $unit => $bytes) {
        $in_unit = $value / $bytes;
        if ($in_unit > 0.9) {
            return rtrim(rtrim(number_format($in_unit, 2, ',', ''), '0'), ',') . $unit;
        } // if
    } // foreach

    return $value . ' octets';
} // format_file_size

function validate_zend_compatibility_mode(&$results) {
    $ok = true;

    if (version_compare(PHP_VERSION, '5.0') >= 0) {
        if (ini_get('zend.ze1_compatibility_mode')) {
            $results[] = new TestResult('zend.ze1_compatibility_mode is set to On. This can cause some strange problems. It is strongly suggested to turn this value to Off (in your php.ini file)', STATUS_WARNING);
            $ok = false;
        } else {
            $results[] = new TestResult('zend.ze1_compatibility_mode is turned Off', STATUS_OK);
        } // if
    } // if

    return $ok;
} // validate_zend_compatibility_mode

function validate_extensions(&$results) {
    $ok = true;

    $required_extensions = ['curl', 'ctype', 'imap', 'mbstring',
        'openssl', 'tokenizer', 'zip', 'pdo', 'mysqli', 'bcmath',
       'iconv', 'xml', 'json'];

    foreach ($required_extensions as $required_extension) {
        if (extension_loaded($required_extension)) {
            $results[] = new TestResult("Extension « $required_extension » présente", STATUS_OK);
        } else {
            $results[] = new TestResult("Extension « $required_extension » absente : elle est indispensable", STATUS_ERROR);
            $ok = false;
        } // if
    } // foreach

    // Check for eAccelerator
    if (extension_loaded('eAccelerator') && ini_get('eaccelerator.enable')) {
        $results[] = new TestResult("Le cache eAccelerator est actif et fait planter FoveaDesk : désactivez-le pour ce dossier.", STATUS_ERROR);
        $ok = false;
    } // if

    // Check for XCache
    if (extension_loaded('XCache') && ini_get('xcache.cacher')) {
        $results[] = new TestResult("Le cache XCache est actif et fait planter FoveaDesk : désactivez-le pour ce dossier.", STATUS_ERROR);
        $ok = false;
    } // if

    $recommended_extensions = [
        // 'imap' => 'IMAP extension is used for connecting to mail server using IMAP settings to fetch emails in the system.',
        // 'mcrypt' => 'Optional extension',
        // 'gd' => 'GD is used for image manipulation. Without it, system is not able to create thumbnails for files or manage avatars, logos and project icons. Please refer to <a href="http://www.php.net/manual/en/image.installation.php">this</a> page for installation instructions',
        // 'mbstring' => 'MultiByte String is used for work with Unicode. Without it, system may not split words and string properly and you can have weird question mark characters in Recent Activities for example. Please refer to <a href="http://www.php.net/manual/en/mbstring.installation.php">this</a> page for installation instructions',
        // 'curl' => 'cURL is used to support various network tasks. Please refer to <a href="http://www.php.net/manual/en/curl.installation.php">this</a> page for installation instructions',
        // 'iconv' => 'Iconv is used for character set conversion. Without it, system is a bit slower when converting different character set. Please refer to <a href="http://www.php.net/manual/en/iconv.installation.php">this</a> page for installation instructions',
        // 'imap' => 'IMAP is used to connect to POP3 and IMAP servers. Without it, Incoming Mail module will not work. Please refer to <a href="http://www.php.net/manual/en/imap.installation.php">this</a> page for installation instructions',
        // 'zlib' => 'ZLIB is used to read and write gzip (.gz) compressed files',
        // SVN extension ommited, to avoid confusion
    ];

    foreach ($recommended_extensions as $recommended_extension => $recommended_extension_desc) {
        if (extension_loaded($recommended_extension)) {
            $results[] = new TestResult("Extension conseillée « $recommended_extension » présente", STATUS_OK);
        } else {
            $results[] = new TestResult("Extension « $recommended_extension » absente. <span class=\"details\">$recommended_extension_desc</span>", STATUS_WARNING);
        } // if
    } // foreach

    return $ok;
} // validate_extensions

/**
 * function to check if there are laravel required functions are disabled
 */
function checkDisabledFunctions(&$results) {
    $ok = true;
    $sets = explode(",", ini_get('disable_functions'));
    $required_functions = ['escapeshellarg'];
    // dd($required_functions,$sets);
    foreach ($sets as $key) {
        $key = trim($key);
        foreach ($required_functions as $value) {
            if($key == $value) {
                if (strpos(ini_get('disable_functions'), $key) !== false) {
                    $results[] = new TestResult("La fonction « $value » est indispensable : activez-la dans php.ini ou demandez-le à l’administrateur du serveur", STATUS_ERROR);
                    $ok = false;
                } else {
                    $results[] = new TestResult("Toutes les fonctions nécessaires sont présentes", STATUS_OK);
                }
            }
        }
    }
    return $ok;
}

function checkMaxExecutiontime(&$results)
{
    $ok = true;
    if ((int)ini_get('max_execution_time') >=  120) {
        $results[] = new TestResult("Durée d’exécution autorisée suffisante", STATUS_OK);
    } else {
        $results[] = new TestResult("Durée d’exécution autorisée trop courte : 120 secondes conseillées", STATUS_WARNING);
    }
    return $ok;
}

// ---------------------------------------------------
//  Do the magic
// ---------------------------------------------------

$results = [];

$php_ok = validate_php($results);
$memory_ok = validate_memory_limit($results);
$extensions_ok = validate_extensions($results);
$file_permission = checkFilePermission($results);
$required_functions = checkDisabledFunctions($results);
$check_execution_time = checkMaxExecutiontime($results);
?>
<p class="setup-actions step">
<?php 
foreach ($results as $result) {
    print '<span class="' . strtolower($result->status) . '">' . $libelles[$result->status] . '</span> &mdash; ' . $result->message . '<br/>';
} // foreach
?>
</p>
<?php
if ($php_ok && $memory_ok && $extensions_ok && $file_permission && $required_functions && $check_execution_time) {
    ?>
</div>  

            <div class="woocommerce-message woocommerce-tracker" >
                <p id="pass">Ce serveur peut faire fonctionner FoveaDesk</p>
            </div>


    <form action="{{URL::route('postprerequisites')}}" method="post"  class="border-line">
        {{ csrf_field() }}
        <p class="setup-actions step">
            <input type="submit" id="submitme" class="button-primary button button-large button-next" value="Continuer">
            <a href="{!! route('licence') !!}" class="button button-large button-next" style="float: left">Précédent</a>
        </p>
    </form>
</br>
    <?php
} else {

    ?></div><br>
            
            <div class="woocommerce-message woocommerce-tracker" >
                <p id="fail">Ce serveur ne remplit pas les conditions pour FoveaDesk</p>
            </div>
<p class="setup-actions step">
    <a href="{{URL::route('licence')}}" style="float: left"><button value="prev" class="button-primary button button-large">Précédent</button></a>
    <button disabled="" class="button-primary button button-large button-next" style="float: right">Continuer</button>
</p> <?php
}
?>

<div id="legend">
        {{-- <ul> --}}
          <p><span class="ok">OK</span> &mdash; Tout va bien<br/>
          <span class="warning">Attention</span> &mdash; Pas bloquant, mais conseillé pour certaines fonctions<br/>
          <span class="error">Erreur</span> &mdash; Indispensable : FoveaDesk ne peut pas fonctionner sans</p>
        {{-- </ul> --}}
      </div>
</div>
</div>
@stop
