#!/usr/bin/php
<?php
// Ignora avisos relacionados ao PATH
error_reporting(E_ALL & ~E_NOTICE); // Ignora avisos
ini_set('display_errors', 0); // Desliga a exibição de erros

require_once '/var/lib/asterisk/agi-bin/phpagi.php';
$agi = new AGI();

// Função para reproduzir áudio customizado ou do padrão do Asterisk
function playAudio($filename) {
    global $agi;
    $agi->verbose("Playing file: $filename", 1);  // Mensagem de depuração
    $agi->stream_file($filename);  // Reproduz o arquivo de áudio
}

// Função para buscar dados da loteria do arquivo JSON local
function getLotteryData($lotteryFile) {
    $json = file_get_contents("/var/lib/asterisk/agi-bin/$lotteryFile");
    return json_decode($json, true);
}

// Mensagem de boas-vindas
playAudio('loteria-welcome');

// Menu de opções com digit escape
$menuOptions = 'loteria-menu';
$choice = $agi->get_data($menuOptions, 5000, 1); // Permite interrupção e espera 5s

// Captura a escolha do usuário com digit escape
$lotteryMap = array(
    1 => 'megasena.json',
    2 => 'quina.json',
    3 => 'lotofacil.json',
    4 => 'lotomania.json'
);

if (!isset($lotteryMap[$choice['result']])) {
    // Reproduz mensagem de escolha inválida e encerra a chamada
    playAudio('loteria-invalid');
    exit;
}

// Obtém os dados da loteria escolhida do arquivo JSON local
$lotteryFile = $lotteryMap[$choice['result']];
$data = getLotteryData($lotteryFile);

if (!$data || isset($data['error'])) {
    // Reproduz mensagem de erro e encerra a chamada
    playAudio('loteria-error');
    exit;
}

// Reproduz os resultados da loteria
playAudio('loteria-concurso');
$agi->say_number($data['numero']);

// Verifica e formata a data do sorteio
$agi->verbose("Data original: " . $data['dataApuracao'], 1);
$dateParts = explode('/', $data['dataApuracao']);
$dia = $dateParts[0];
$mes = $dateParts[1] - 1; // Ajusta o mês para o índice correto do áudio
$ano = $dateParts[2];
$agi->verbose("Data formatada: Dia $dia do mês $mes de $ano", 1);

// Reproduz a data do sorteio
playAudio('loteria-data');
$agi->say_number($dia);
playAudio('digits/pt-de'); // Fala "de"
playAudio("digits/mon-$mes"); // Fala o mês
playAudio('digits/pt-de'); // Fala "de"
$agi->say_number($ano);

// Reproduz as dezenas sorteadas
playAudio('loteria-dezenas');
foreach ($data['listaDezenas'] as $dezena) {
    $agi->say_number($dezena);
}

// Adiciona uma pausa após as dezenas
sleep(2);

// Analisando a faixa de prêmio principal
$faixa1Premio = null;
foreach ($data['listaRateioPremio'] as $premio) {
    if ($premio['faixa'] == 1) {
        $faixa1Premio = $premio;
        break;
    }
}

if ($faixa1Premio) {
    // Fala primeiro o número de acertos
    $descricao = explode(' ', $faixa1Premio['descricaoFaixa']);
    $numAcertos = isset($descricao[0]) ? intval($descricao[0]) : 0;

    $agi->say_number($numAcertos);
    playAudio('loteria-acertos');

    // Fala o número de ganhadores antes do áudio "loteria-ganhadores"
    if ($faixa1Premio['numeroDeGanhadores'] > 0) {
        $agi->say_number($faixa1Premio['numeroDeGanhadores']);
        playAudio('loteria-ganhadores');

        // Agora sim, fala "Premiação"
        playAudio('loteria-premiacao');

        // Fala o valor do prêmio sem centavos
        $valorPremio = intval($faixa1Premio['valorPremio']);
        $agi->say_number($valorPremio);
        playAudio('loteria-reais');
    } else {
        // Caso não haja ganhadores, segue a nova lógica
        playAudio('loteria-semganhadores');
        playAudio('loteria-acumulado');
        playAudio('loteria-valorEstimado');

        if (isset($data['valorEstimadoProximoConcurso'])) {
            $agi->say_number(intval($data['valorEstimadoProximoConcurso']));
        }
        playAudio('loteria-reais');
    }
} else {
    playAudio('loteria-sem-premio');
}

// Encerra a chamada
exit;
?>

