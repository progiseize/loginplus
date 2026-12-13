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
		$sql.= " (label,message,destinataire,is_read,author,date_creation,force_view,date_expiration,entity)";
		$sql.= " VALUES (";
		$sql.= " '".$this->db->escape($this->label)."'";
		$sql.= ", '".$this->db->escape($this->message)."'";
		$sql.= ", '".$this->db->escape($this->destinataire)."'";
		$sql.= ", '[]'";
		$sql.= ", ".((int) $user->id);
		$sql.= ", '".$this->db->idate(dol_now())."'";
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
	// GROUPES ET TAGS D'UN UTILISATEUR (POUR LES DESTINATAIRES)
	/*****************************************************************/
	private function getUserTargets($loguser){

		$groupids = array();
		$ug = new UserGroup($this->db);
		$user_groups = $ug->listGroupsForUser($loguser->id);
		if(is_array($user_groups)):
			foreach($user_groups as $group): $groupids[] = (int) $group->id; endforeach;
		endif;

		$tagids = array();
		$user_tags = $loguser->getCategoriesCommon('user');
		if(is_array($user_tags)):
			foreach($user_tags as $tag): $tagids[] = (int) $tag; endforeach;
		endif;

		return array($groupids, $tagids);
	}

	/*****************************************************************/
	// UN UTILISATEUR FAIT-IL PARTIE DES DESTINATAIRES (JSON DE LA COLONNE destinataire) ?
	/*****************************************************************/
	public static function isRecipient($destinataire, $userid, $groupids, $tagids){

		$dest = json_decode((string) $destinataire, true);
		if(!is_array($dest) || empty($dest['mode'])): return false; endif;

		$params = (!empty($dest['params']) && is_array($dest['params'])) ? array_map('intval', $dest['params']) : array();

		switch($dest['mode']):
			case 'all': return true;
			case 'users': return in_array((int) $userid, $params, true);
			case 'groups': return count(array_intersect($params, $groupids)) > 0;
			case 'tags': return count(array_intersect($params, $tagids)) > 0;
		endswitch;

		return false;
	}

	/*****************************************************************/
	// UTILISATEURS ACTIFS DESTINATAIRES D'UN MESSAGE (JSON DE LA COLONNE destinataire)
	/*****************************************************************/
	public function getRecipientIds($destinataire){

		$dest = json_decode((string) $destinataire, true);
		if(!is_array($dest) || empty($dest['mode'])): return array(); endif;

		$params = (!empty($dest['params']) && is_array($dest['params'])) ? array_filter(array_map('intval', $dest['params'])) : array();

		$sql = '';
		switch($dest['mode']):
			case 'all':
				$sql = "SELECT u.rowid as id FROM ".MAIN_DB_PREFIX."user as u WHERE u.statut = 1 AND u.entity IN (".getEntity('user').")";
			break;
			case 'users':
				if(empty($params)): return array(); endif;
				$sql = "SELECT u.rowid as id FROM ".MAIN_DB_PREFIX."user as u WHERE u.statut = 1 AND u.rowid IN (".implode(',', $params).")";
			break;
			case 'groups':
				if(empty($params)): return array(); endif;
				$sql = "SELECT DISTINCT u.rowid as id FROM ".MAIN_DB_PREFIX."usergroup_user as ugu";
				$sql .= " INNER JOIN ".MAIN_DB_PREFIX."user as u ON u.rowid = ugu.fk_user";
				$sql .= " WHERE u.statut = 1 AND ugu.fk_usergroup IN (".implode(',', $params).")";
			break;
			case 'tags':
				if(empty($params)): return array(); endif;
				$sql = "SELECT DISTINCT u.rowid as id FROM ".MAIN_DB_PREFIX."categorie_user as cu";
				$sql .= " INNER JOIN ".MAIN_DB_PREFIX."user as u ON u.rowid = cu.fk_user";
				$sql .= " WHERE u.statut = 1 AND cu.fk_categorie IN (".implode(',', $params).")";
			break;
			default: return array();
		endswitch;

		$ids = array();
		$result = $this->db->query($sql);
		if($result):
			while($obj = $this->db->fetch_object($result)): $ids[] = (int) $obj->id; endwhile;
		endif;

		return $ids;
	}

	/*****************************************************************/
	// LECTURES D'UN MESSAGE : userid => date de lecture (JSON DE LA COLONNE is_read)
	/*****************************************************************/
	public static function getReads($is_read){

		$reads = array();
		$isread_tab = json_decode((string) $is_read, true);
		if(!is_array($isread_tab)): return $reads; endif;

		foreach($isread_tab as $isread):
			if(!empty($isread['userid'])): $reads[(int) $isread['userid']] = isset($isread['read_date']) ? (string) $isread['read_date'] : ''; endif;
		endforeach;

		return $reads;
	}

	/*****************************************************************/
	// UN UTILISATEUR A-T-IL LU LE MESSAGE (JSON DE LA COLONNE is_read) ?
	/*****************************************************************/
	public static function hasBeenReadBy($is_read, $userid){

		$isread_tab = json_decode((string) $is_read, true);
		if(!is_array($isread_tab)): return false; endif;

		foreach($isread_tab as $isread):
			if(isset($isread['userid']) && (int) $isread['userid'] == (int) $userid): return true; endif;
		endforeach;

		return false;
	}

	/*****************************************************************/
	// LE MESSAGE CHARGE EST-IL DESTINE A CET UTILISATEUR ?
	/*****************************************************************/
	public function isForUser($loguser){

		global $conf;

		if(empty($this->rowid) || (int) $this->entity != (int) $conf->entity): return false; endif;

		list($groupids, $tagids) = $this->getUserTargets($loguser);

		return self::isRecipient($this->destinataire, $loguser->id, $groupids, $tagids);
	}

	/*****************************************************************/
	// RECUPERER LES MESSAGES A AFFICHER A UN UTILISATEUR
	// Filtre en PHP (pas de fonction JSON en SQL) : compatible MySQL, MariaDB et PostgreSQL
	/*****************************************************************/
	public function getUserMsgs($loguser){

		global $conf;

		$messages = array();
		$userid = (int) $loguser->id;
		$now = date('Y-m-d H:i:s');

		list($groupids, $tagids) = $this->getUserTargets($loguser);

		$sql = "SELECT rowid, label, message, destinataire, is_read, author, author_maj, date_creation, force_view, date_expiration, nb_view";
		$sql .= " FROM ".MAIN_DB_PREFIX.$this->table_element;
		$sql .= " WHERE entity = ".((int) $conf->entity);
		$sql .= " ORDER BY date_creation, rowid";

		$result = $this->db->query($sql);
		if(!$result): return $messages; endif;

		while($obj = $this->db->fetch_object($result)):
			if(!self::isRecipient($obj->destinataire, $userid, $groupids, $tagids)): continue; endif;
			$forced = (!empty($obj->force_view) && !empty($obj->date_expiration) && $obj->date_expiration > $now);
			if($forced || !self::hasBeenReadBy($obj->is_read, $userid)): $messages[] = $obj; endif;
		endwhile;

		// ON AJOUTE + 1 A L'AFFICHAGE DE CHAQUE MSG
		if(!empty($messages)):
			$ids = array();
			foreach($messages as $msg): $ids[] = (int) $msg->rowid; endforeach;
			$this->db->query("UPDATE ".MAIN_DB_PREFIX.$this->table_element." SET nb_view = nb_view + 1 WHERE rowid IN (".implode(',', $ids).")");
		endif;

		return $messages;
	}

	/*****************************************************************/
	// MARQUER COMME LU (UNIQUEMENT SI LE MESSAGE EST DESTINE A L'UTILISATEUR)
	/*****************************************************************/
	public function setRead($msg_id, $loguser){

		if($this->fetch($msg_id) <= 0): return -1; endif;
		if(!$this->isForUser($loguser)): return -2; endif;

		$user_id = (int) $loguser->id;

		if(self::hasBeenReadBy($this->is_read, $user_id)): return 0; endif;

		$isread_tab = json_decode((string) $this->is_read, true);
		if(!is_array($isread_tab)): $isread_tab = array(); endif;

		$isread_tab[] = array('userid' => $user_id, 'read_date' => date('Y-m-d H:i:s'));

		$upsql = "UPDATE ".MAIN_DB_PREFIX.$this->table_element;
		$upsql .= " SET is_read = '".$this->db->escape(json_encode($isread_tab))."'";
		$upsql .= " WHERE rowid = ".((int) $this->rowid);

		if($this->db->query($upsql)): return true; else: return false; endif;
	}
}
