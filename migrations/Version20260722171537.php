<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260722171537 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add favorite table (anonymous visitor stars) and spot.created_by (custom spot ownership)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE favorite (id UUID NOT NULL, visitor_id UUID NOT NULL, created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL, spot_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_68C58ED92DF1D37C ON favorite (spot_id)');
        $this->addSql('CREATE UNIQUE INDEX favorite_visitor_spot ON favorite (visitor_id, spot_id)');
        $this->addSql('ALTER TABLE favorite ADD CONSTRAINT FK_68C58ED92DF1D37C FOREIGN KEY (spot_id) REFERENCES spot (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE spot ADD created_by UUID DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE favorite DROP CONSTRAINT FK_68C58ED92DF1D37C');
        $this->addSql('DROP TABLE favorite');
        $this->addSql('ALTER TABLE spot DROP created_by');
    }
}
