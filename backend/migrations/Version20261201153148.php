<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201153148 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Recipe cooking time and diet (omnivore/vegetarian/vegan), for ranking filters.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE recipe ADD cooking_minutes SMALLINT DEFAULT NULL, ADD diet VARCHAR(20) DEFAULT \'omnivore\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE recipe DROP cooking_minutes, DROP diet');
    }
}
