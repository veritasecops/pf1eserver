CREATE TABLE rate_limits (
	bucket VARCHAR(64) NOT NULL, 
	attempts INTEGER NOT NULL, 
	window_start DATETIME(6) NOT NULL, 
	PRIMARY KEY (bucket)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rulebook_deletions (
	book_id VARCHAR(32) NOT NULL, 
	retry_at DATETIME(6) NOT NULL, 
	PRIMARY KEY (book_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rulebooks (
	id VARCHAR(32) NOT NULL, 
	title VARCHAR(150) NOT NULL, 
	access_mask INTEGER NOT NULL, 
	category VARCHAR(16), 
	PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE schema_migrations (
	version INTEGER NOT NULL AUTO_INCREMENT, 
	name VARCHAR(100) NOT NULL, 
	applied_at DATETIME(6) NOT NULL, 
	PRIMARY KEY (version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE transaction_guards (
	id INTEGER NOT NULL AUTO_INCREMENT, 
	PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
	id BIGINT NOT NULL AUTO_INCREMENT, 
	email VARCHAR(190) NOT NULL, 
	name VARCHAR(100) NOT NULL, 
	`role` VARCHAR(10) NOT NULL, 
	password_hash VARCHAR(255) NOT NULL, 
	active BOOL NOT NULL, 
	must_change_password BOOL NOT NULL, 
	totp_required BOOL NOT NULL, 
	totp_enabled BOOL NOT NULL, 
	totp_secret TEXT, 
	pending_totp TEXT, 
	pending_totp_at DATETIME(6), 
	last_totp_counter BIGINT NOT NULL, 
	bio TEXT NOT NULL, 
	timezone VARCHAR(80) NOT NULL, 
	created_at DATETIME(6) NOT NULL, 
	last_login DATETIME(6), 
	email_verified_at DATETIME(6), 
	email_verification_required BOOL NOT NULL, 
	PRIMARY KEY (id), 
	UNIQUE (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX ix_users_role ON users (`role`);

CREATE TABLE account_tokens (
	token_hash VARCHAR(64) NOT NULL, 
	user_id BIGINT NOT NULL, 
	email VARCHAR(190) NOT NULL, 
	purpose VARCHAR(15) NOT NULL, 
	password_digest VARCHAR(64) NOT NULL, 
	expires_at DATETIME(6) NOT NULL, 
	used_at DATETIME(6), 
	created_at DATETIME(6) NOT NULL, 
	PRIMARY KEY (token_hash), 
	FOREIGN KEY(user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX ix_account_tokens_user_id ON account_tokens (user_id);

CREATE INDEX ix_account_tokens_expires_at ON account_tokens (expires_at);

CREATE TABLE audit_events (
	id BIGINT NOT NULL AUTO_INCREMENT, 
	actor_id BIGINT, 
	event VARCHAR(80) NOT NULL, 
	detail VARCHAR(500) NOT NULL, 
	created_at DATETIME(6) NOT NULL, 
	PRIMARY KEY (id), 
	FOREIGN KEY(actor_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX ix_audit_events_created_at ON audit_events (created_at);

CREATE TABLE campaigns (
	id BIGINT NOT NULL AUTO_INCREMENT, 
	owner_id BIGINT NOT NULL, 
	name VARCHAR(150) NOT NULL, 
	description MEDIUMTEXT NOT NULL, 
	setting VARCHAR(150) NOT NULL, 
	xp_speed VARCHAR(6) NOT NULL DEFAULT 'slow', 
	banner MEDIUMBLOB, 
	version INTEGER NOT NULL, 
	created_at DATETIME(6) NOT NULL, 
	PRIMARY KEY (id), 
	FOREIGN KEY(owner_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX ix_campaigns_owner_id ON campaigns (owner_id);

CREATE TABLE email_configuration (
	id INTEGER NOT NULL AUTO_INCREMENT, 
	enabled BOOL NOT NULL, 
	provider VARCHAR(10) NOT NULL, 
	public_base_url VARCHAR(300) NOT NULL, 
	sender_name VARCHAR(100) NOT NULL, 
	sender_email VARCHAR(190) NOT NULL, 
	reply_to VARCHAR(190) NOT NULL, 
	brevo_key TEXT, 
	smtp_host VARCHAR(253) NOT NULL, 
	smtp_port INTEGER NOT NULL, 
	smtp_security VARCHAR(10) NOT NULL, 
	smtp_username VARCHAR(254) NOT NULL, 
	smtp_password TEXT, 
	version INTEGER NOT NULL, 
	updated_at DATETIME(6) NOT NULL, 
	updated_by BIGINT, 
	PRIMARY KEY (id), 
	FOREIGN KEY(updated_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE email_deliveries (
	id BIGINT NOT NULL AUTO_INCREMENT, 
	actor_id BIGINT, 
	recipient VARCHAR(190) NOT NULL, 
	provider VARCHAR(10) NOT NULL, 
	configuration_version INTEGER NOT NULL, 
	purpose VARCHAR(30) NOT NULL, 
	status VARCHAR(15) NOT NULL, 
	detail VARCHAR(300) NOT NULL, 
	message_id VARCHAR(255) NOT NULL, 
	created_at DATETIME(6) NOT NULL, 
	completed_at DATETIME(6), 
	PRIMARY KEY (id), 
	FOREIGN KEY(actor_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX ix_email_deliveries_created_at ON email_deliveries (created_at);

CREATE TABLE recovery_codes (
	id BIGINT NOT NULL AUTO_INCREMENT, 
	user_id BIGINT NOT NULL, 
	code_hash VARCHAR(64) NOT NULL, 
	PRIMARY KEY (id), 
	FOREIGN KEY(user_id) REFERENCES users (id) ON DELETE CASCADE, 
	UNIQUE (code_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX ix_recovery_codes_user_id ON recovery_codes (user_id);

CREATE TABLE rule_catalog (
	id INTEGER NOT NULL AUTO_INCREMENT, 
	data JSON NOT NULL, 
	version INTEGER NOT NULL, 
	updated_at DATETIME(6) NOT NULL, 
	updated_by BIGINT, 
	PRIMARY KEY (id), 
	FOREIGN KEY(updated_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rulebook_indexes (
	book_id VARCHAR(32) NOT NULL, 
	generation VARCHAR(32) NOT NULL, 
	active_generation VARCHAR(32), 
	status VARCHAR(16) NOT NULL, 
	completed_pages INTEGER NOT NULL, 
	total_pages INTEGER NOT NULL, 
	failed_pages INTEGER NOT NULL, 
	attempts INTEGER NOT NULL, 
	retry_at DATETIME(6) NOT NULL, 
	lease_until DATETIME(6), 
	lease_token VARCHAR(32), 
	force_ocr BOOL NOT NULL, 
	fingerprint VARCHAR(64), 
	pipeline_version INTEGER NOT NULL, 
	indexed_at DATETIME(6), 
	error VARCHAR(300) NOT NULL, 
	PRIMARY KEY (book_id), 
	FOREIGN KEY(book_id) REFERENCES rulebooks (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX ix_rulebook_indexes_status ON rulebook_indexes (status);

CREATE TABLE rulebook_pages (
	id BIGINT NOT NULL AUTO_INCREMENT, 
	book_id VARCHAR(32) NOT NULL, 
	generation VARCHAR(32) NOT NULL, 
	page INTEGER NOT NULL, 
	body MEDIUMTEXT NOT NULL, 
	search_text MEDIUMTEXT NOT NULL, 
	method VARCHAR(10) NOT NULL, 
	error VARCHAR(200) NOT NULL, 
	PRIMARY KEY (id), 
	CONSTRAINT uq_rulebook_index_page UNIQUE (book_id, generation, page), 
	FOREIGN KEY(book_id) REFERENCES rulebooks (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE FULLTEXT INDEX ft_rulebook_page_text ON rulebook_pages (search_text);

CREATE INDEX ix_rulebook_pages_book_id ON rulebook_pages (book_id);

CREATE TABLE web_sessions (
	token_hash VARCHAR(64) NOT NULL, 
	user_id BIGINT, 
	csrf VARCHAR(64) NOT NULL, 
	phase VARCHAR(20) NOT NULL, 
	mfa_verified BOOL NOT NULL, 
	created_at DATETIME(6) NOT NULL, 
	last_seen DATETIME(6) NOT NULL, 
	expires_at DATETIME(6) NOT NULL, 
	next_path VARCHAR(300) NOT NULL, 
	flash JSON, 
	PRIMARY KEY (token_hash), 
	FOREIGN KEY(user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX ix_web_sessions_user_id ON web_sessions (user_id);

CREATE TABLE campaign_monsters (
	id BIGINT NOT NULL AUTO_INCREMENT, 
	campaign_id BIGINT NOT NULL, 
	monster_key VARCHAR(64) NOT NULL, 
	stat_block JSON, 
	version INTEGER NOT NULL DEFAULT '1', 
	PRIMARY KEY (id), 
	FOREIGN KEY(campaign_id) REFERENCES campaigns (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX ix_campaign_monsters_campaign_key ON campaign_monsters (campaign_id, monster_key);

CREATE TABLE characters (
	id BIGINT NOT NULL AUTO_INCREMENT, 
	owner_id BIGINT NOT NULL, 
	campaign_id BIGINT, 
	is_npc BOOL NOT NULL DEFAULT '0', 
	name VARCHAR(150) NOT NULL, 
	ancestry VARCHAR(100) NOT NULL, 
	class_name VARCHAR(100) NOT NULL, 
	level INTEGER NOT NULL, 
	notes MEDIUMTEXT NOT NULL, 
	sheet_data JSON, 
	play_data JSON, 
	portrait MEDIUMBLOB, 
	header_background MEDIUMBLOB, 
	version INTEGER NOT NULL, 
	created_at DATETIME(6) NOT NULL, 
	PRIMARY KEY (id), 
	FOREIGN KEY(owner_id) REFERENCES users (id) ON DELETE CASCADE, 
	FOREIGN KEY(campaign_id) REFERENCES campaigns (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX ix_characters_owner_id ON characters (owner_id);

CREATE INDEX ix_characters_campaign_id ON characters (campaign_id);

CREATE TABLE invitations (
	id BIGINT NOT NULL AUTO_INCREMENT, 
	campaign_id BIGINT NOT NULL, 
	created_by BIGINT, 
	email VARCHAR(190) NOT NULL, 
	token_hash VARCHAR(64) NOT NULL, 
	expires_at DATETIME(6) NOT NULL, 
	revoked BOOL NOT NULL, 
	accepted_by BIGINT, 
	accepted_at DATETIME(6), 
	created_at DATETIME(6) NOT NULL, 
	PRIMARY KEY (id), 
	FOREIGN KEY(campaign_id) REFERENCES campaigns (id) ON DELETE CASCADE, 
	FOREIGN KEY(created_by) REFERENCES users (id) ON DELETE SET NULL, 
	UNIQUE (token_hash), 
	FOREIGN KEY(accepted_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX ix_invitations_campaign_id ON invitations (campaign_id);

CREATE TABLE memberships (
	campaign_id BIGINT NOT NULL, 
	user_id BIGINT NOT NULL, 
	joined_at DATETIME(6) NOT NULL, 
	PRIMARY KEY (campaign_id, user_id), 
	FOREIGN KEY(campaign_id) REFERENCES campaigns (id) ON DELETE CASCADE, 
	FOREIGN KEY(user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE character_drafts (
	id VARCHAR(32) NOT NULL, 
	actor_id BIGINT NOT NULL, 
	npc_campaign_id BIGINT, 
	mode VARCHAR(10) NOT NULL, 
	editing_id BIGINT, 
	existing_version INTEGER, 
	data JSON NOT NULL, 
	portrait_changed BOOL NOT NULL, 
	portrait MEDIUMBLOB, 
	step INTEGER NOT NULL, 
	version INTEGER NOT NULL, 
	completed_id BIGINT, 
	finalized_at DATETIME(6), 
	created_at DATETIME(6) NOT NULL, 
	updated_at DATETIME(6) NOT NULL, 
	PRIMARY KEY (id), 
	FOREIGN KEY(actor_id) REFERENCES users (id) ON DELETE CASCADE, 
	CONSTRAINT fk_character_drafts_npc_campaign FOREIGN KEY(npc_campaign_id) REFERENCES campaigns (id) ON DELETE CASCADE, 
	FOREIGN KEY(editing_id) REFERENCES characters (id) ON DELETE SET NULL, 
	FOREIGN KEY(completed_id) REFERENCES characters (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX ix_character_drafts_actor_id ON character_drafts (actor_id);

CREATE TABLE coin_transactions (
	id BIGINT NOT NULL AUTO_INCREMENT, 
	character_id BIGINT NOT NULL, 
	actor_id BIGINT, 
	source VARCHAR(32) NOT NULL, 
	`before` JSON NOT NULL, 
	after JSON NOT NULL, 
	delta JSON NOT NULL, 
	net_cp BIGINT NOT NULL, 
	created_at DATETIME(6) NOT NULL, 
	PRIMARY KEY (id), 
	FOREIGN KEY(character_id) REFERENCES characters (id) ON DELETE CASCADE, 
	FOREIGN KEY(actor_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX ix_coin_transactions_character_id ON coin_transactions (character_id);

CREATE TABLE email_outbox (
	delivery_id BIGINT NOT NULL, 
	subject VARCHAR(200) NOT NULL, 
	encrypted_body TEXT, 
	token_hash VARCHAR(64), 
	invitation_id BIGINT, 
	PRIMARY KEY (delivery_id), 
	FOREIGN KEY(delivery_id) REFERENCES email_deliveries (id) ON DELETE CASCADE, 
	FOREIGN KEY(token_hash) REFERENCES account_tokens (token_hash) ON DELETE SET NULL, 
	FOREIGN KEY(invitation_id) REFERENCES invitations (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE dice_rolls (
	id VARCHAR(32) NOT NULL, 
	draft_id VARCHAR(32) NOT NULL, 
	actor_id BIGINT NOT NULL, 
	request_id VARCHAR(32) NOT NULL, 
	purpose VARCHAR(10) NOT NULL, 
	result JSON NOT NULL, 
	created_at DATETIME(6) NOT NULL, 
	PRIMARY KEY (id), 
	CONSTRAINT uq_draft_roll_request UNIQUE (draft_id, request_id), 
	FOREIGN KEY(draft_id) REFERENCES character_drafts (id) ON DELETE CASCADE, 
	FOREIGN KEY(actor_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX ix_dice_rolls_actor_id ON dice_rolls (actor_id);

CREATE INDEX ix_dice_rolls_draft_id ON dice_rolls (draft_id);