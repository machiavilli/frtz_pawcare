<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20251211210000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add image column to category table';
    }

    public function up(Schema $schema): void
    {
        // Only add the image column if it doesn't exist
        $this->addSql('ALTER TABLE category ADD COLUMN IF NOT EXISTS image VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE category DROP COLUMN IF EXISTS image');
    }
}
