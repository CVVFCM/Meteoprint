<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260715100313 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the hourly_forecast table (hour-by-hour /hours pages)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE hourly_forecast (id UUID NOT NULL, position JSONB NOT NULL, day DATE NOT NULL, generated_at TIMESTAMP(0) WITH TIME ZONE NOT NULL, slots JSONB NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_5D40E287462CE4F5E5A02990 ON hourly_forecast (position, day)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE hourly_forecast');
    }
}
