<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260123120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add invitation fields to User entity';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE `user` ADD invitation_token VARCHAR(100) DEFAULT NULL');
        $this->addSql('ALTER TABLE `user` ADD invitation_expires_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
        $this->addSql('ALTER TABLE `user` ADD is_active TINYINT(1) NOT NULL DEFAULT 1');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE `user` DROP invitation_token');
        $this->addSql('ALTER TABLE `user` DROP invitation_expires_at');
        $this->addSql('ALTER TABLE `user` DROP is_active');
    }
}
