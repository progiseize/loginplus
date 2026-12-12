-- Copyright (C) 2022 ProgiSeize <contact@progiseize.fr>
--
-- This program and files/directory inner it is free software: you can 
-- redistribute it and/or modify it under the terms of the 
-- GNU Affero General Public License (AGPL) as published by
-- the Free Software Foundation, either version 3 of the License, or
-- (at your option) any later version.
--
-- This program is distributed in the hope that it will be useful,
-- but WITHOUT ANY WARRANTY; without even the implied warranty of
-- MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
-- GNU AGPL for more details.
--
-- You should have received a copy of the GNU AGPL
-- along with this program.  If not, see <https://www.gnu.org/licenses/agpl-3.0.html>.
--
-- Welcome messages. Syntax of Dolibarr (converted by Dolibarr for PostgreSQL).
-- destinataire and is_read contain JSON, stored as text: they are read by PHP, no JSON function in SQL.
-- On an existing installation, the table already exists and is kept (columns json are read the same way).

CREATE TABLE llx_loginplus_msg(
  rowid integer AUTO_INCREMENT PRIMARY KEY NOT NULL,
  entity integer DEFAULT 1 NOT NULL,
  label varchar(120) NOT NULL,
  message text NOT NULL,
  destinataire text,
  is_read text,
  author integer NOT NULL,
  author_maj integer DEFAULT 0 NOT NULL,
  date_creation datetime,
  tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  force_view smallint DEFAULT 0 NOT NULL,
  date_expiration datetime,
  nb_view integer DEFAULT 0 NOT NULL
) ENGINE=innodb;
