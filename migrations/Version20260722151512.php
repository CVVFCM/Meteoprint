<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260722151512 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add insee_code to spot (stable upsert key for imported cities)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE spot ADD insee_code VARCHAR(5) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX spot_insee_code_lookup ON spot (insee_code)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX spot_insee_code_lookup');
        $this->addSql('ALTER TABLE spot DROP insee_code');
    }
}
