<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260124000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add resetToken and resetTokenExpiresAt fields to User entity';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE `user` ADD reset_token VARCHAR(100) DEFAULT NULL');
        $this->addSql('ALTER TABLE `user` ADD reset_token_expires_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE `user` DROP reset_token');
        $this->addSql('ALTER TABLE `user` DROP reset_token_expires_at');
    }
}
