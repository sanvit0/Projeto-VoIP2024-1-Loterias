# Projeto VoIP 2024.1 - URA de Loterias (Asterisk + AGI)

Este repositório contém a implementação de uma Unidade de Resposta Audível (URA) desenvolvida para o PABX IP Asterisk. O sistema tem como objetivo permitir a consulta automatizada de resultados de loterias (Mega-Sena, Quina, Lotofácil e Lotomania) e a verificação de acertos de apostas através de chamadas telefônicas.

O projeto utiliza a interface AGI (Asterisk Gateway Interface) para integrar o plano de discagem do Asterisk com scripts desenvolvidos em PHP.

## Descrição do Projeto

O sistema opera através de menus de navegação por áudio, onde o usuário interage utilizando os tons DTMF do telefone. O backend da aplicação foi desenvolvido para operar em dois modos distintos:

1.  **Modo Online (API):** Os dados são obtidos em tempo real consultando a API pública de loterias da Caixa Econômica Federal.
2.  **Modo Offline (Local):** Os dados são lidos a partir de arquivos JSON armazenados localmente no servidor, simulando o funcionamento em ambientes sem acesso à internet ou para fins de teste controlado.

A estrutura de diretórios deste repositório foi organizada para espelhar a estrutura de arquivos padrão de sistemas Linux (`/var/lib/asterisk`), facilitando o processo de implantação.

## Estrutura do Repositório

* **extensions.conf - 5000 - 6000.txt**: Contém os contextos e extensões necessários para configurar o plano de discagem (Dialplan) do Asterisk.
* **Fluxograma.html**: Arquivo contendo a representação visual do fluxo lógico da URA, detalhando as árvores de decisão e tratamento de erros.
* **var/**: Diretório principal contendo os arquivos de produção.
    * **var/lib/asterisk/agi-bin/**: Contém os scripts PHP e os arquivos de dados JSON.
    * **var/lib/asterisk/sounds/**: Contém os arquivos de áudio (.gsm ou .wav) utilizados nas mensagens da URA.

## Detalhamento dos Scripts AGI

Os scripts estão localizados em `var/lib/asterisk/agi-bin/` e são divididos por funcionalidade:

### 1. Consulta de Resultados

Permite que o usuário ouça os números sorteados, data do concurso e valores de premiação do último sorteio.

* **consultaloterias.php**: Conecta-se à API da Caixa (`https://servicebus2.caixa.gov.br/portaldeloterias/api/`) para obter os dados atualizados.
* **consultaloterias2.php**: Realiza a leitura dos arquivos locais (`megasena.json`, `quina.json`, etc.) para obter os dados.

### 2. Verificação de Acertos

Permite que o usuário digite as dezenas de sua aposta. O sistema compara a entrada com o resultado oficial e informa a quantidade de acertos.

* **verifica_acertos.php**: Recebe os dígitos via DTMF e compara com o resultado obtido via API Online.
* **verifica_acertos2.php**: Recebe os dígitos via DTMF e compara com o resultado armazenado nos arquivos JSON locais. Utiliza a função `array_intersect` para calcular a interseção entre a aposta e o resultado.

## Instalação e Configuração

Como o repositório segue a hierarquia do sistema de arquivos, a instalação consiste na cópia dos arquivos para os diretórios do sistema.

### 1. Transferência de Arquivos
A partir da raiz deste repositório, execute o comando para copiar a estrutura `var` para a raiz do sistema operacional:

```bash
cp -r var/* /var/

2. Permissões de Execução
É necessário garantir que o usuário do Asterisk tenha permissão para ler e executar os scripts PHP. Execute os comandos abaixo no servidor:

chmod +x /var/lib/asterisk/agi-bin/*.php
chown -R asterisk:asterisk /var/lib/asterisk/agi-bin/
chown -R asterisk:asterisk /var/lib/asterisk/sounds/

Configuração do Plano de Discagem
Edite o arquivo /etc/asterisk/extensions.conf e adicione o conteúdo presente no arquivo extensions.conf - 5000 - 6000.txt. As extensões configuradas são:

Ramal 5000: Consulta de Resultados (Modo API Online).

Ramal 5001: Consulta de Resultados (Modo JSON Local).

Ramal 6000: Verificação de Acertos (Modo API Online).

Ramal 6001: Verificação de Acertos (Modo JSON Local).

4. Aplicação das Configurações
Acesse a interface de linha de comando do Asterisk (CLI) e recarregue as configurações:

asterisk -rvvv
core reload
dialplan reload

Requisitos do Sistema
Servidor Asterisk instalado e configurado.

Interpretador PHP instalado.

Biblioteca php-agi configurada no diretório de scripts.

Conexão com a internet (para os scripts de modo Online).

Codecs de áudio compatíveis com os arquivos presentes em sounds/.

Desenvolvido como atividade da disciplina de VoIP - 2024.1.
