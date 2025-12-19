#!/usr/bin/php
<?php
error_reporting(E_ALL & ~E_NOTICE);
ini_set('display_errors', 1);

if (!isset($_SERVER['PATH'])) {
    $_SERVER['PATH'] = '/usr/bin:/bin:/usr/sbin:/sbin';
}

require_once '/var/lib/asterisk/agi-bin/phpagi.php';
$agi = new AGI();

$agi->verbose("Starting verifica_acertos.php script", 1);

function playAudio($filename) {
    global $agi;
    $agi->verbose("Playing file: $filename", 1);
    $agi->stream_file($filename);
}

$agi->verbose("Playing welcome message", 1);
playAudio('acertos-welcome');

// Menu de opções com digit escape
$menuOptions = 'acertos-menu';
$choice = $agi->get_data($menuOptions, 5000, 1); // Permite interrupção e espera 5s

$lotteryMap = array(
    1 => 'megasena.json',
    2 => 'quina.json',
    3 => 'lotofacil.json',
    4 => 'lotomania.json'
);

if (!isset($lotteryMap[$choice['result']])) {
    playAudio('acertos-invalid');
    exit;
}

$lotteryFile = $lotteryMap[$choice['result']];
$agi->verbose("Selected lottery file: $lotteryFile", 1);

$agi->verbose("Playing user numbers prompt", 1);
playAudio('acertos-user-numbers');

$agi->verbose("Capturing user input", 1);
$response = $agi->get_data('beep', 20000);
$userInput = $response['result'];
$agi->verbose("User input: $userInput", 1);

if (substr($userInput, -2) == '##') {
    $userInput = substr($userInput, 0, -2);
}

$agi->verbose("Processed user input: $userInput", 1);

$userNumbers = array();
for ($i = 0; $i < strlen($userInput); $i += 2) {
    $userNumbers[] = substr($userInput, $i, 2);
}

$agi->verbose("User numbers: " . implode(', ', $userNumbers), 1);

$agi->verbose("Fetching lottery data from JSON file", 1);
$json = file_get_contents("/var/lib/asterisk/agi-bin/$lotteryFile");
$data = json_decode($json, true);

$formattedData = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
$agi->verbose("Lottery data: " . $formattedData, 1);

if (!$data || isset($data['error'])) {
    playAudio('acertos-error');
    $agi->verbose("Error loading lottery data", 1);
    exit;
}

$agi->verbose("Checking user numbers against lottery numbers", 1);
$acertos = array_intersect($data['listaDezenas'], $userNumbers);
$numAcertos = count($acertos);

$agi->verbose("Number of matches: $numAcertos", 1);

playAudio('acertos-num');
$agi->say_number($numAcertos);
playAudio('acertos-dezenas');

foreach ($acertos as $acerto) {
    $agi->say_number($acerto);
    $agi->verbose("Matched number: $acerto", 1);
}

$agi->verbose("Ending verifica_acertos.php script", 1);

exit;
?>

