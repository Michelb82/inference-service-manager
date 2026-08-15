<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260812000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create identity and customer tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE identity (
                id UUID NOT NULL,
                username VARCHAR(180) NOT NULL,
                password_hash VARCHAR(255) DEFAULT NULL,
                email VARCHAR(255) DEFAULT NULL,
                roles JSONB NOT NULL DEFAULT '["ROLE_USER"]',
                reset_token VARCHAR(255) DEFAULT NULL,
                reset_token_expires_at TIMESTAMPTZ DEFAULT NULL,
                created_at TIMESTAMPTZ NOT NULL,
                updated_at TIMESTAMPTZ NOT NULL,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX uniq_identity_username ON identity (username)');
        $this->addSql('CREATE UNIQUE INDEX uniq_identity_email ON identity (email) WHERE email IS NOT NULL');

        $this->addSql(<<<'SQL'
            CREATE TABLE customer (
                id UUID NOT NULL,
                identity_id UUID NOT NULL,
                first_name VARCHAR(255) DEFAULT NULL,
                last_name VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMPTZ NOT NULL,
                updated_at TIMESTAMPTZ NOT NULL,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX uniq_customer_identity ON customer (identity_id)');
        $this->addSql('ALTER TABLE customer ADD CONSTRAINT fk_customer_identity FOREIGN KEY (identity_id) REFERENCES identity (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE customer DROP CONSTRAINT fk_customer_identity');
        $this->addSql('DROP TABLE customer');
        $this->addSql('DROP TABLE identity');
    }
}
