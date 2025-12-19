#!/usr/bin/php
<?php
// Ignorar avisos relacionados ao PATH e exibir todos os outros erros
error_reporting(E_ALL & ~E_NOTICE);
ini_set('display_errors', 1);

// Definir PATH se não estiver definido
if (!isset($_SERVER['PATH'])) {
    $_SERVER['PATH'] = '/usr/bin:/bin:/usr/sbin:/sbin';
}

// Incluir biblioteca PHPAGI
require_once '/var/lib/asterisk/agi-bin/phpagi.php';
$agi = new AGI();

// Mensagem de depuração indicando início do script
$agi->verbose("Starting verifica_acertos.php script", 1);

// Função para reproduzir arquivos de áudio
function playAudio($filename) {
    global $agi;
    // Mensagem de depuração indicando o arquivo de áudio sendo tocado
    $agi->verbose("Playing file: $filename", 1);
    // Tocar o arquivo de áudio
    $agi->stream_file($filename);
}

// Mensagem de boas-vindas
$agi->verbose("Playing welcome message", 1);
playAudio('acertos-welcome');

// Menu de opções com digit escape
$menuOptions = 'acertos-menu';
$choice = $agi->get_data($menuOptions, 5000, 1); // Permite interrupção e espera 5 segundos

// Mapeamento de opções do menu para tipos de loteria
$lotteryMap = array(
    1 => 'megasena',
    2 => 'quina',
    3 => 'lotofacil',
    4 => 'lotomania'
);

// Verificar se a escolha do usuário é válida
if (!isset($lotteryMap[$choice['result']])) {
    // Reproduzir mensagem de erro e encerrar chamada
    playAudio('acertos-invalid');
    exit;
}

// Selecionar loteria com base na escolha do usuário
$lottery = $lotteryMap[$choice['result']];
$agi->verbose("Selected lottery: $lottery", 1);

// Mensagem para solicitar números do usuário
$agi->verbose("Playing user numbers prompt", 1);
playAudio('acertos-user-numbers');

// Capturar entrada do usuário (números)
$agi->verbose("Capturing user input", 1);
$response = $agi->get_data('beep', 20000);
$userInput = $response['result'];
$agi->verbose("User input: $userInput", 1);

// Remover '##' do final da entrada do usuário, se presente
if (substr($userInput, -2) == '##') {
    $userInput = substr($userInput, 0, -2);
}

// Mensagem de depuração com a entrada do usuário processada
$agi->verbose("Processed user input: $userInput", 1);

// Dividir a entrada do usuário em dezenas
$userNumbers = array();
for ($i = 0; $i < strlen($userInput); $i += 2) {
    $userNumbers[] = substr($userInput, $i, 2);
}

// Mensagem de depuração com os números do usuário
$agi->verbose("User numbers: " . implode(', ', $userNumbers), 1);

// Buscar dados da loteria na API da Caixa
$agi->verbose("Fetching lottery data from API", 1);
$apiUrl = "https://servicebus2.caixa.gov.br/portaldeloterias/api/{$lottery}";
$json = file_get_contents($apiUrl);
$data = json_decode($json, true);

// Mensagem de depuração com os dados da loteria formatados
$formattedData = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
$agi->verbose("Lottery data: " . $formattedData, 1);

// Verificar se os dados da loteria foram carregados com sucesso
if (!$data || isset($data['error'])) {
    // Reproduzir mensagem de erro e encerrar chamada
    playAudio('acertos-error');
    $agi->verbose("Error loading lottery data", 1);
    exit;
}

// Comparar os números do usuário com os números sorteados
$agi->verbose("Checking user numbers against lottery numbers", 1);
$acertos = array_intersect($data['listaDezenas'], $userNumbers);
$numAcertos = count($acertos);

// Mensagem de depuração com o número de acertos
$agi->verbose("Number of matches: $numAcertos", 1);

// Reproduzir o número de acertos
playAudio('acertos-num');
$agi->say_number($numAcertos);
playAudio('acertos-dezenas');

// Reproduzir cada número acertado
foreach ($acertos as $acerto) {
    $agi->say_number($acerto);
    $agi->verbose("Matched number: $acerto", 1);
}

// Mensagem de depuração indicando o fim do script
$agi->verbose("Ending verifica_acertos.php script", 1);

// Encerrar o script
exit;
?>

