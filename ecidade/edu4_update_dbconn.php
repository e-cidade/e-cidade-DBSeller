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
 * Seguranca: esta rotina nao exigia login e sobrescrevia libs/db_conn.php.
 * Qualquer requisicao anonima derrubava o sistema (arquivo de conexao gravado com
 * servidor/base vazios) e, em instalacoes que emulam register_globals para
 * GET/POST, os valores da requisicao iam sem escape para o arquivo PHP
 * (injecao de codigo).
 * Agora: sessao de administrador obrigatoria, servidor/porta da conexao atual,
 * nome da base validado, valores gravados com var_export() e sem system().
 */
include(modification("libs/db_stdlib.php"));
include(modification("libs/db_conecta.php"));

if (db_getsession("DB_id_usuario") != 1 && db_getsession("DB_administrador") != 1) {
  header("HTTP/1.0 403 Forbidden");
  echo "Acesso negado.";
  exit;
}

$base_destino = isset($_POST["base_destino"]) ? $_POST["base_destino"] : (isset($_GET["base_destino"]) ? $_GET["base_destino"] : "");
if (!preg_match('/^[A-Za-z0-9_]+$/', (string) $base_destino)) {
  echo "Base de destino invalida.";
  exit;
}
// db_conecta.php ja definiu servidor/porta a partir do db_conn.php ou da sessao
$sServidor = (string) $DB_SERVIDOR;
$sPorta    = (string) $DB_PORTA;
if (!preg_match('/^[A-Za-z0-9._-]+$/', $sServidor) || !preg_match('/^[0-9]+$/', $sPorta)) {
  echo "Servidor ou porta da conexao atual invalidos.";
  exit;
}

umask(74);
$arquivo_conn = "tmp/db_conn.php";
$fd1 = fopen($arquivo_conn,"w");
fputs($fd1,"<?\n");
fputs($fd1,'$DB_COR_FUNDO = "#00CCFF";'."\n");
fputs($fd1,'$DB_FILES = "/dbportal2/imagens/files";'."\n");
fputs($fd1,'$DB_DIRPCB = "/home/sistema";'."\n");
fputs($fd1,'$DB_EXEC = "/usr/bin/dbs";'."\n");
fputs($fd1,'$DB_NETSTAT = "netstat";'."\n");
fputs($fd1,'$DB_USUARIO = "postgres";'."\n");
fputs($fd1,'$DB_SENHA = "";'."\n");
fputs($fd1,'$DB_SERVIDOR = '.var_export($sServidor, true).';'."\n");
fputs($fd1,'$DB_BASE = '.var_export($base_destino, true).';'."\n");
fputs($fd1,'$DB_BASE_CORRETA = "";'."\n");
fputs($fd1,'$DB_PORTA = '.var_export($sPorta, true).';'."\n");
fputs($fd1,'$DB_SELLER = "on";'."\n");
fputs($fd1,'?>'."\n");
fclose($fd1);
if(!@copy($arquivo_conn,"libs/db_conn.php")){
 echo "ERRO copiando arquivo conexão";
 @unlink($arquivo_conn);
 exit;
}
@unlink($arquivo_conn);
?>