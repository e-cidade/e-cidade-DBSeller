<?php
/*
 *     E-cidade Software Publico para Gestao Municipal
 *  Copyright (C) 2009  DBSeller Servicos de Informatica
 *                            www.dbseller.com.br
 *                         e-cidade@dbseller.com.br
 *
 *  Este programa e software livre; voce pode redistribui-lo e/ou
 *  modifica-lo sob os termos da Licenca Publica Geral GNU, conforme
 *  publicada pela Free Software Foundation; tanto a versao 2 da
 *  Licenca como (a seu criterio) qualquer versao mais nova.
 *
 *  Este programa e distribuido na expectativa de ser util, mas SEM
 *  QUALQUER GARANTIA; sem mesmo a garantia implicita de
 *  COMERCIALIZACAO ou de ADEQUACAO A QUALQUER PROPOSITO EM
 *  PARTICULAR. Consulte a Licenca Publica Geral GNU para obter mais
 *  detalhes.
 *
 *  Voce deve ter recebido uma copia da Licenca Publica Geral GNU
 *  junto com este programa; se nao, escreva para a Free Software
 *  Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA
 *  02111-1307, USA.
 *
 *  Copia da licenca no diretorio licenca/licenca_en.txt
 *                                licenca/licenca_pt.txt
 */

/**
 * Seguranca: valida um caminho de arquivo recebido do cliente (GET/POST).
 *
 * Varias telas recebiam pela requisicao o caminho de um arquivo gerado pelo
 * proprio sistema (logs, XML, TXT em tmp/) e o abriam sem validacao, o que
 * permitia ler qualquer arquivo do servidor (libs/db_conn.php, arquivos de
 * configuracao, sessoes) ou, com file_get_contents, fazer requisicoes a
 * outros hosts (SSRF).
 *
 * @param  string $sCaminho     caminho recebido (relativo a raiz do e-Cidade ou absoluto)
 * @param  array  $aDiretorios  diretorios permitidos, ex.: array(ECIDADE_PATH . 'tmp')
 * @param  array  $aExtensoes   extensoes permitidas (minusculas); vazio = qualquer, exceto PHP
 * @return string|false         caminho real do arquivo ou false quando nao permitido
 */
function db_caminho_permitido($sCaminho, array $aDiretorios, array $aExtensoes = array()) {

  if (!is_string($sCaminho) || $sCaminho === '' || strpos($sCaminho, "\0") !== false
      || preg_match('#^[a-z][a-z0-9+.-]*://#i', $sCaminho)) {
    return false;
  }

  $sReal = realpath($sCaminho);
  if ($sReal === false || !is_file($sReal)) {
    return false;
  }

  $sNome     = basename($sReal);
  $sExtensao = strtolower(pathinfo($sReal, PATHINFO_EXTENSION));
  if ($sNome[0] === '.' || strpos($sNome, 'sess_') === 0
      || in_array($sExtensao, array('php', 'phtml', 'phar', 'inc', 'ini'))) {
    return false;
  }

  if (!empty($aExtensoes) && !in_array($sExtensao, $aExtensoes, true)) {
    return false;
  }

  foreach ($aDiretorios as $sDiretorio) {
    $sDiretorioReal = realpath($sDiretorio);
    if ($sDiretorioReal !== false && strpos($sReal, $sDiretorioReal . DIRECTORY_SEPARATOR) === 0) {
      return $sReal;
    }
  }

  return false;
}
