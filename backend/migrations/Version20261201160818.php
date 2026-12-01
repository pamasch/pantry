<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201160818 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Pantry Agent audit log: agent_run 1:n agent_step.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE agent_run (id INT AUTO_INCREMENT NOT NULL, prompt LONGTEXT NOT NULL, status VARCHAR(30) NOT NULL, summary LONGTEXT DEFAULT NULL, proposal JSON DEFAULT NULL, input_tokens INT NOT NULL, output_tokens INT NOT NULL, created_at DATETIME NOT NULL, shopping_list_id INT DEFAULT NULL, INDEX IDX_AC4401AA23245BF9 (shopping_list_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE agent_step (id INT AUTO_INCREMENT NOT NULL, position SMALLINT NOT NULL, kind VARCHAR(10) NOT NULL, tool VARCHAR(60) DEFAULT NULL, input JSON NOT NULL, output JSON NOT NULL, input_tokens INT NOT NULL, output_tokens INT NOT NULL, latency_ms INT NOT NULL, run_id INT NOT NULL, INDEX IDX_EE2244DF84E3FEC4 (run_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE agent_run ADD CONSTRAINT FK_AC4401AA23245BF9 FOREIGN KEY (shopping_list_id) REFERENCES shopping_list (id)');
        $this->addSql('ALTER TABLE agent_step ADD CONSTRAINT FK_EE2244DF84E3FEC4 FOREIGN KEY (run_id) REFERENCES agent_run (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE agent_run DROP FOREIGN KEY FK_AC4401AA23245BF9');
        $this->addSql('ALTER TABLE agent_step DROP FOREIGN KEY FK_EE2244DF84E3FEC4');
        $this->addSql('DROP TABLE agent_run');
        $this->addSql('DROP TABLE agent_step');
    }
}
