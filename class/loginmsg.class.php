<?php
/*
 * Copyright (C) 2022 ProgiSeize <contact@progiseize.fr>
 *
 * This program and files/directory inner it is free software: you can
 * redistribute it and/or modify it under the terms of the
 * GNU Affero General Public License (AGPL) as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU AGPL for more details.
 *
 * You should have received a copy of the GNU AGPL
 * along with this program.  If not, see <https://www.gnu.org/licenses/agpl-3.0.html>.
 */


require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/categories/class/categorie.class.php';
require_once DOL_DOCUMENT_ROOT.'/user/class/usergroup.class.php';

class LoginMsg {


	public $table_element = 'loginplus_msg';

	public $rowid;
	public $label;
	public $message;
	public $destinataire;
	public $is_read;

	public $author;
	public $author_maj;
	public $date_creation;

	public $force_view;
	public $date_expiration;
	public $nb_view;
	public $entity;

	public $db;

	public function __construct($db){$this->db = $db;}

	/*****************************************************************/
	// COMPTER LES MESSAGES (TOTAL)
	/*****************************************************************/
	public function count_all(){

		global $conf;

		$sql = "SELECT count(rowid) as nbrow FROM ".MAIN_DB_PREFIX.$this->table_element;
		$sql .= " WHERE entity = ".((int) $conf->entity);
		$result = $this->db->query($sql);

		if($result):
			$obj = $this->db->fetch_object($result);
			return (int) $obj->nbrow;
		else: return -1;
		endif;
	}

	/*****************************************************************/
	// RECUPERER LA LISTE DES GROUPES USERS
	/*****************************************************************/
	public function get_usersGroups(){

		global $conf;

		$groups = array();

		$sql = "SELECT rowid, nom FROM ".MAIN_DB_PREFIX."usergroup";
		$sql .= " WHERE entity = ".((int) $conf->entity);
		$sql .= " ORDER BY rowid";
		$result = $this->db->query($sql);

		if($result):
			while($obj = $this->db->fetch_object($result)):
				$groups[$obj->rowid] = $obj->nom;
			endwhile;
		else: dol_print_error($this->db);
		endif;

		return $groups;
	}

	/*****************************************************************/
	// RECUPERER UN MESSAGE (DE L'ENTITE COURANTE)
	/*****************************************************************/
	public function fetch($rowid){

		global $conf;

		$sql = "SELECT * FROM ".MAIN_DB_PREFIX.$this->table_element;
		$sql .= " WHERE rowid = ".((int) $rowid);
		$sql .= " AND entity = ".((int) $conf->entity);

		$result = $this->db->query($sql);
		if(!$result): return -1; endif;

		$item = $this->db->fetch_object($result);
		if(!$item): return -1; endif;

		$this->rowid = $item->rowid;
		$this->label = $item->label;
		$this->message = $item->message;
		$this->destinataire = $item->destinataire;
		$this->is_read = $item->is_read;
		$this->author = $item->author;
		$this->author_maj = $item->author_maj;
		$this->date_creation = $item->date_creation;
		$this->force_view = $item->force_view;
		$this->date_expiration = $item->date_expiration;
		$this->nb_view = $item->nb_view;
		$this->entity = $item->entity;

		return $this->rowid;
	}

	/*****************************************************************/
	// RECUPERER LA LISTE DE TOUS LES MESSAGES
	/*****************************************************************/
	public function list_messages(){

		global $conf;

		$list_msgs = array();

		$sql = "SELECT * FROM ".MAIN_DB_PREFIX.$this->table_element;
		$sql .= " WHERE entity = ".((int) $conf->entity);
		$sql .= " ORDER BY date_creation";
		$result = $this->db->query($sql);

		if($result):
			while($obj = $this->db->fetch_object($result)):
				$list_msgs[$obj->rowid] = $obj;
			endwhile;
		else: dol_print_error($this->db);
		endif;

		return $list_msgs;
	}

	/*****************************************************************/
	// AJOUTER UN NOUVEAU MESSAGE
	/*****************************************************************/
	public function addNewMsg($user){

		global $conf;

		if(!$user->hasRight('loginplus', 'gerer_messages')): return false; endif;

		$sql = "INSERT INTO ".MAIN_DB_PREFIX.$this->table_element;
		$sql.= " (label,message,destinataire,is_read,author,force_view,date_expiration,entity)";
		$sql.= " VALUES (";
		$sql.= " '".$this->db->escape($this->label)."'";
		$sql.= ", '".$this->db->escape($this->message)."'";
		$sql.= ", '".$this->db->escape($this->destinataire)."'";
		$sql.= ", '[]'";
		$sql.= ", ".((int) $user->id);
		$sql.= ", ".((int) $this->force_view);
		if(!empty($this->date_expiration)): $sql.= ", '".$this->db->escape($this->date_expiration)."'";
		else: $sql.= ", NULL"; endif;
		$sql.= ", ".((int) $conf->entity);
		$sql.= ")";

		$result = $this->db->query($sql);

		if ($result):
			$this->rowid = $this->db->last_insert_id(MAIN_DB_PREFIX.$this->table_element);
			$this->author = $user->id;
			$this->entity = $conf->entity;
			return $this->rowid;
		else:
			return false;
		endif;
	}

	/*****************************************************************/
	// SUPPRIMER UN MESSAGE
	/*****************************************************************/
	public function deleteMsg($rowid,$user){

		global $conf;

		if(!$user->hasRight('loginplus', 'gerer_messages')): return -1; endif;

		// On récupère le message (de l'entité courante uniquement)
		if($this->fetch($rowid) <= 0): return -2; endif;

		// On check l'auteur
		$author = new User($this->db);
		$author->fetch($this->author);

		if(!$user->admin && $author->admin): return -3; endif;

		$sql = "DELETE FROM ".MAIN_DB_PREFIX.$this->table_element;
		$sql .= " WHERE rowid = ".((int) $this->rowid);
		$sql .= " AND entity = ".((int) $conf->entity);

		if($this->db->query($sql)): return true;
		else: return -2; endif;
	}

	/*****************************************************************/
	// UPDATE MESSAGE
	/*****************************************************************/
	public function updateMsg($user){

		global $conf;

		if(!$user->hasRight('loginplus', 'gerer_messages')): return false; endif;
		if(empty($this->rowid)): return false; endif;

		$sql = "UPDATE ".MAIN_DB_PREFIX.$this->table_element;
		$sql .= " SET label = '".$this->db->escape($this->label)."'";
		$sql .= ", message  = '".$this->db->escape($this->message)."'";
		$sql .= ", destinataire  = '".$this->db->escape($this->destinataire)."'";
		$sql .= ", author_maj  = ".((int) $user->id);
		$sql .= ", force_view  = ".((int) $this->force_view);
		if(!empty($this->date_expiration)): $sql .= ", date_expiration  = '".$this->db->escape($this->date_expiration)."'";
		else: $sql .= ", date_expiration  = NULL"; endif;
		$sql .= " WHERE rowid = ".((int) $this->rowid);
		$sql .= " AND entity = ".((int) $conf->entity);

		if($this->db->query($sql)): return true;
		else: return false; endif;
	}

	/*****************************************************************/
	// LE MESSAGE CHARGE EST-IL DESTINE A CET UTILISATEUR ?
	/*****************************************************************/
	public function isForUser($loguser){

		global $conf;

		if(empty($this->rowid) || (int) $this->entity != (int) $conf->entity): return false; endif;

		$dest = json_decode((string) $this->destinataire, true);
		if(!is_array($dest) || empty($dest['mode'])): return false; endif;

		$params = (!empty($dest['params']) && is_array($dest['params'])) ? array_map('intval', $dest['params']) : array();

		switch($dest['mode']):
			case 'all':
				return true;
			case 'users':
				return in_array((int) $loguser->id, $params, true);
			case 'groups':
				$ug = new UserGroup($this->db);
				$user_groups = $ug->listGroupsForUser($loguser->id);
				if(is_array($user_groups)):
					foreach($user_groups as $group):
						if(in_array((int) $group->id, $params, true)): return true; endif;
					endforeach;
				endif;
				return false;
			case 'tags':
				$user_tags = $loguser->getCategoriesCommon('user');
				if(is_array($user_tags)):
					foreach($user_tags as $tag):
						if(in_array((int) $tag, $params, true)): return true; endif;
					endforeach;
				endif;
				return false;
		endswitch;

		return false;
	}

	/*****************************************************************/
	// RECUPERER TOUS LES MESSAGES D'UN UTILISATEUR
	/*****************************************************************/
	public function getUserMsgs($loguser){

		global $conf;

		$messages = array();

		$userid = (int) $loguser->id;
		$now = $this->db->escape(date('Y-m-d H:i:s'));

		$sqlnotread = " AND (";
		$sqlnotread .= "NOT JSON_CONTAINS(is_read, '{\"userid\":".$userid."}')";
		$sqlnotread .= " OR (force_view = 1 AND date_expiration > '".$now."')";
		$sqlnotread .= ")";

		// ON RECUPERE LES MESSAGES DE TOUT LE MONDE
		$sql = "SELECT * FROM ".MAIN_DB_PREFIX.$this->table_element;
		$sql .= " WHERE JSON_VALUE(destinataire, '$.mode') = 'all'";
		$sql .= " AND entity = ".((int) $conf->entity);
		$sql .= $sqlnotread;

		$result = $this->db->query($sql);
		if($result): while($obj = $this->db->fetch_object($result)): array_push($messages, $obj); endwhile; endif;

		// ON RECUPERE LES MESSAGES DE TAGS
		$user_tags = $loguser->getCategoriesCommon('user'); $i = 0;
		if(!empty($user_tags) && is_array($user_tags)):
			$sql = "SELECT * FROM ".MAIN_DB_PREFIX.$this->table_element;
			$sql .= " WHERE JSON_VALUE(destinataire, '$.mode') = 'tags'";
			$sql .= " AND entity = ".((int) $conf->entity);
			$sql .= " AND (";
			foreach ($user_tags as $tag): $i++; if($i > 1): $sql .= " OR"; endif;
				$sql .= " JSON_CONTAINS(destinataire, '\"".((int) $tag)."\"', '$.params')";
			endforeach;
			$sql .= ")";
			$sql .= $sqlnotread;

			$result = $this->db->query($sql);
			if($result): while($obj = $this->db->fetch_object($result)): array_push($messages, $obj); endwhile; endif;
		endif;

		// ON RECUPERE LES MESSAGES DE GROUPES
		$ug = new UserGroup($this->db);
		$user_groups = $ug->listGroupsForUser($userid); $i = 0;
		if(!empty($user_groups) && is_array($user_groups)):
			$sql = "SELECT * FROM ".MAIN_DB_PREFIX.$this->table_element;
			$sql .= " WHERE JSON_VALUE(destinataire, '$.mode') = 'groups'";
			$sql .= " AND entity = ".((int) $conf->entity);
			$sql .= " AND (";
			foreach ($user_groups as $group): $i++; if($i > 1): $sql .= " OR"; endif;
				$sql .= " JSON_CONTAINS(destinataire, '\"".((int) $group->id)."\"', '$.params')";
			endforeach;
			$sql .= ")";
			$sql .= $sqlnotread;

			$result = $this->db->query($sql);
			if($result): while($obj = $this->db->fetch_object($result)): array_push($messages, $obj); endwhile; endif;
		endif;

		// ON RECUPERE LES MESSAGES UTILISATEURS SPEC.
		$sql = "SELECT * FROM ".MAIN_DB_PREFIX.$this->table_element;
		$sql .= " WHERE JSON_VALUE(destinataire, '$.mode') = 'users'";
		$sql .= " AND JSON_CONTAINS(destinataire, '\"".$userid."\"', '$.params')";
		$sql .= " AND entity = ".((int) $conf->entity);
		$sql .= $sqlnotread;

		$result = $this->db->query($sql);
		if($result): while($obj = $this->db->fetch_object($result)): array_push($messages, $obj); endwhile; endif;

		// ON AJOUTE + 1 A L'AFFICHAGE DE CHAQUE MSG
		foreach ($messages as $msg):
			$upsql = "UPDATE ".MAIN_DB_PREFIX.$this->table_element;
			$upsql .= " SET nb_view = nb_view + 1";
			$upsql .= " WHERE rowid = ".((int) $msg->rowid);
			$this->db->query($upsql);
		endforeach;

		return $messages;
	}

	/*****************************************************************/
	// MARQUER COMME LU (UNIQUEMENT SI LE MESSAGE EST DESTINE A L'UTILISATEUR)
	/*****************************************************************/
	public function setRead($msg_id, $loguser){

		if($this->fetch($msg_id) <= 0): return -1; endif;
		if(!$this->isForUser($loguser)): return -2; endif;

		$user_id = (int) $loguser->id;

		$isread_tab = json_decode((string) $this->is_read, true);
		if(!is_array($isread_tab)): $isread_tab = array(); endif;

		foreach($isread_tab as $isread):
			if(isset($isread['userid']) && (int) $isread['userid'] == $user_id): return 0; endif;
		endforeach;

		$isread_tab[] = array('userid' => $user_id, 'read_date' => date('Y-m-d H:i:s'));

		$upsql = "UPDATE ".MAIN_DB_PREFIX.$this->table_element;
		$upsql .= " SET is_read = '".$this->db->escape(json_encode($isread_tab))."'";
		$upsql .= " WHERE rowid = ".((int) $this->rowid);

		if($this->db->query($upsql)): return true; else: return false; endif;
	}
}
