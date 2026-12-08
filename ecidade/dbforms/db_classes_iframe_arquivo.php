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
 * Seguranca: as telas dbforms/db_classes_iframe_* recebem pela URL, em base64,
 * o caminho do arquivo PHP temporario gerado por db_classesgenericas.php
 * (tempnam("/tmp" | "tmp/", "iframe") . ".php") e fazem include() e unlink()
 * dele. Sem validacao, qualquer caminho era incluido (LFI: sessoes PHP
 * envenenadas, uploads em tmp/) ou apagado.
 *
 * Retorna true somente para arquivos iframe*.php diretamente em /tmp (ou no
 * diretorio temporario do sistema) ou em tmp/ do e-Cidade.
 *
 * @param  string $sArquivoBase64 caminho codificado em base64, como recebido
 * @return boolean
 */
function db_classes_iframe_arquivo_valido($sArquivoBase64) {

  if (!is_string($sArquivoBase64) || $sArquivoBase64 === '') {
    return false;
  }

  $sArquivo = base64_decode($sArquivoBase64, true);
  if ($sArquivo === false || !preg_match('/^iframe[A-Za-z0-9]+\.php$/', basename($sArquivo))) {
    return false;
  }

  $sDiretorio = realpath(dirname($sArquivo));
  if ($sDiretorio === false) {
    return false;
  }

  $aPermitidos = array_filter(array(
    realpath('/tmp'),
    realpath(sys_get_temp_dir()),
    realpath(ECIDADE_PATH . 'tmp')
  ));

  return in_array($sDiretorio, $aPermitidos, true);
}
