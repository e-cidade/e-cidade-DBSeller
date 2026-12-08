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

/*
 * Seguranca: o termo pesquisado ia sem escape para o SQL executado na base
 * template1 (SQL injection sem autenticacao) e a resposta trazia usuario e
 * senha do banco em base64 para cada base encontrada. Agora o termo e escapado,
 * o servidor e validado contra $DB_CONEXAO e as credenciais so sao devolvidas
 * em ambiente local (APP_ENV=local), unico caso em que o login v4 as utiliza
 * (ver AuthService/DatabaseMiddleware).
 */
require_once modification("libs/db_conn.php");
require_once modification("libs/db_stdlib.php");
require_once modification("libs/JSON.php");
require_once modification("std/DBString.php");
require_once modification("libs/db_utils.php");
$oJson     = new services_json();
$sBaseName = isset($_POST["string"]) ? (string) $_POST["string"] : "";
$aBases    = array();

if (!isset($DB_CONEXAO) || !is_array($DB_CONEXAO)) {
  $DB_CONEXAO = array();
}

$lEnviaCredenciais = (env('APP_ENV') === 'local');

/**
 * Pesquisa as bases de um servidor configurado em $DB_CONEXAO
 */
function buscaBasesServidor(array $aConexao, $sBaseName, $lEnviaCredenciais) {

  $aRetorno = array();
  $Con      = @pg_connect("host=".$aConexao["SERVIDOR"]." dbname=template1 port=".$aConexao["PORTA"]." user=".$aConexao["USUARIO"]." password=".$aConexao["SENHA"]);
  if (!$Con) {
    return $aRetorno;
  }

  $sUsuario = $lEnviaCredenciais ? base64_encode($aConexao["USUARIO"]) : "";
  $sSenha   = $lEnviaCredenciais ? base64_encode($aConexao["SENHA"]) : "";
  $sPrefixo = $aConexao["SERVIDOR"].":".$aConexao["PORTA"].":";
  $sTermo   = pg_escape_string($Con, str_replace(array("\\", "%", "_"), array("\\\\", "\\%", "\\_"), $sBaseName));

  $sSql  = "select '".pg_escape_string($Con, $sPrefixo.$sUsuario.":".$sSenha.":")."'||datname as cod, ";
  $sSql .= "       '".pg_escape_string($Con, $sPrefixo)."'||datname as label ";
  $sSql .= "  from pg_database ";
  $sSql .= " where datname ilike '%".$sTermo."%' order by datname";

  $rsBase = db_query($Con, $sSql);
  if ($rsBase && pg_numrows($rsBase) > 0) {
    for ($i = 0; $i < pg_numrows($rsBase); $i++) {
      $aRetorno[] = db_utils::fieldsMemory($rsBase, $i, false, false, true);
    }
  }
  pg_close($Con);
  return $aRetorno;
}

$sServidor = isset($_POST["servidor"]) ? (string) $_POST["servidor"] : "";

if ($sServidor !== "") {

  // Servidor especifico: deve ser um indice existente de $DB_CONEXAO
  if (ctype_digit($sServidor) && isset($DB_CONEXAO[(int) $sServidor])) {
    $aBases = buscaBasesServidor($DB_CONEXAO[(int) $sServidor], $sBaseName, $lEnviaCredenciais);
  }
} else {

  foreach ($DB_CONEXAO as $aConexao) {
    $aBases = array_merge($aBases, buscaBasesServidor($aConexao, $sBaseName, $lEnviaCredenciais));
  }
}

if (count($aBases) == 0 ) {
	//retorna erro devido a não encontrar nenhuma base de dados
	$oBases = array("cod"=>"0", "label"=>"Nenhuma base de dados encontrada!");
	$aBases[] = $oBases;
}
echo $oJson->encode($aBases);
?>
