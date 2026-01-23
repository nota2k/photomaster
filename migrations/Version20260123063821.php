<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260123063821 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // Ajouter les colonnes firstName et lastName (nullable au début)
        $this->addSql('ALTER TABLE user ADD first_name VARCHAR(80) DEFAULT NULL, ADD last_name VARCHAR(80) DEFAULT NULL, CHANGE invitation_expires_at invitation_expires_at DATETIME DEFAULT NULL, CHANGE is_active is_active TINYINT NOT NULL');

        // Migrer les données existantes : séparer le champ name en firstName et lastName
        $this->addSql('UPDATE user SET first_name = SUBSTRING_INDEX(name, \' \', 1), last_name = SUBSTRING_INDEX(name, \' \', -1) WHERE name IS NOT NULL');

        // Rendre les champs NOT NULL maintenant qu'ils sont remplis
        $this->addSql('ALTER TABLE user MODIFY first_name VARCHAR(80) NOT NULL, MODIFY last_name VARCHAR(80) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `user` DROP first_name, DROP last_name, CHANGE invitation_expires_at invitation_expires_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', CHANGE is_active is_active TINYINT DEFAULT 1 NOT NULL');
    }
}
