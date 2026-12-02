<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201163100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE category (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, position INT NOT NULL, UNIQUE INDEX uniq_category_name (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE customer_order (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, confirmed_at DATETIME DEFAULT NULL, dining_table_id INT NOT NULL, waiter_id INT NOT NULL, INDEX idx_customer_order_status_created (status, created_at), INDEX idx_customer_order_table_status (dining_table_id, status), INDEX IDX_3B1CE6A3695B08DC (dining_table_id), INDEX IDX_3B1CE6A3E9F3D07E (waiter_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE dining_table (id INT AUTO_INCREMENT NOT NULL, number INT NOT NULL, seats INT NOT NULL, active TINYINT NOT NULL, UNIQUE INDEX uniq_dining_table_number (number), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE dish (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, price NUMERIC(12, 4) NOT NULL, preparation_minutes INT DEFAULT NULL, instructions LONGTEXT DEFAULT NULL, active TINYINT NOT NULL, category_id INT DEFAULT NULL, INDEX IDX_957D8CB812469DE2 (category_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE external_product (id INT AUTO_INCREMENT NOT NULL, barcode VARCHAR(64) NOT NULL, name VARCHAR(255) DEFAULT NULL, allergens JSON DEFAULT NULL, allergen_status VARCHAR(20) NOT NULL, fetched_at DATETIME DEFAULT NULL, UNIQUE INDEX uniq_external_product_barcode (barcode), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ingredient (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, base_unit VARCHAR(10) NOT NULL, current_stock NUMERIC(14, 4) DEFAULT \'0.0000\' NOT NULL, min_stock NUMERIC(14, 4) DEFAULT \'0.0000\' NOT NULL, avg_unit_cost NUMERIC(12, 4) DEFAULT \'0.0000\' NOT NULL, manual_allergens JSON DEFAULT NULL, active TINYINT NOT NULL, external_product_id INT DEFAULT NULL, UNIQUE INDEX uniq_ingredient_name (name), INDEX IDX_6BAF78705F7AE988 (external_product_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE inventory (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(20) NOT NULL, started_at DATETIME NOT NULL, validated_at DATETIME DEFAULT NULL, created_by_id INT NOT NULL, INDEX IDX_B12D4A36B03A8386 (created_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE inventory_item (id INT AUTO_INCREMENT NOT NULL, theoretical_qty NUMERIC(14, 4) NOT NULL, counted_qty NUMERIC(14, 4) DEFAULT NULL, variance NUMERIC(14, 4) DEFAULT NULL, inventory_id INT NOT NULL, ingredient_id INT NOT NULL, INDEX IDX_55BDEA309EEA759 (inventory_id), INDEX IDX_55BDEA30933FE08C (ingredient_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE menu (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, price NUMERIC(12, 4) NOT NULL, active TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE menu_section (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, position INT NOT NULL, menu_id INT NOT NULL, INDEX IDX_A5A86751CCD7E912 (menu_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE menu_section_option (id INT AUTO_INCREMENT NOT NULL, menu_section_id INT NOT NULL, dish_id INT NOT NULL, UNIQUE INDEX uniq_menu_section_dish (menu_section_id, dish_id), INDEX IDX_90407B2F98E57A8 (menu_section_id), INDEX IDX_90407B2148EB0CB (dish_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE order_item (id INT AUTO_INCREMENT NOT NULL, quantity INT NOT NULL, status VARCHAR(20) NOT NULL, price_snapshot NUMERIC(12, 4) DEFAULT NULL, cost_snapshot NUMERIC(12, 4) DEFAULT NULL, served_at DATETIME DEFAULT NULL, consumed_at DATETIME DEFAULT NULL, order_id INT NOT NULL, parent_item_id INT DEFAULT NULL, dish_id INT DEFAULT NULL, menu_id INT DEFAULT NULL, INDEX idx_order_item_order (order_id), INDEX idx_order_item_status (status), INDEX idx_order_item_parent (parent_item_id), INDEX IDX_52EA1F09148EB0CB (dish_id), INDEX IDX_52EA1F09CCD7E912 (menu_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE preparation (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, yield_quantity NUMERIC(14, 4) NOT NULL, yield_unit VARCHAR(10) NOT NULL, instructions LONGTEXT DEFAULT NULL, UNIQUE INDEX uniq_preparation_name (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE purchase (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(20) NOT NULL, ordered_at DATETIME DEFAULT NULL, received_at DATETIME DEFAULT NULL, supplier_id INT NOT NULL, created_by_id INT NOT NULL, INDEX IDX_6117D13B2ADD6D8C (supplier_id), INDEX IDX_6117D13BB03A8386 (created_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE purchase_item (id INT AUTO_INCREMENT NOT NULL, quantity NUMERIC(14, 4) NOT NULL, unit VARCHAR(10) NOT NULL, unit_price NUMERIC(12, 4) NOT NULL, purchase_id INT NOT NULL, ingredient_id INT NOT NULL, INDEX IDX_6FA8ED7D558FBEB9 (purchase_id), INDEX IDX_6FA8ED7D933FE08C (ingredient_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE recipe_item (id INT AUTO_INCREMENT NOT NULL, quantity NUMERIC(14, 4) NOT NULL, unit VARCHAR(10) NOT NULL, dish_id INT DEFAULT NULL, preparation_id INT DEFAULT NULL, ingredient_id INT DEFAULT NULL, sub_preparation_id INT DEFAULT NULL, INDEX idx_recipe_item_dish (dish_id), INDEX idx_recipe_item_preparation (preparation_id), INDEX idx_recipe_item_ingredient (ingredient_id), INDEX idx_recipe_item_sub_preparation (sub_preparation_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE stock_movement (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(20) NOT NULL, quantity NUMERIC(14, 4) NOT NULL, unit VARCHAR(10) NOT NULL, unit_cost NUMERIC(12, 4) DEFAULT NULL, reason VARCHAR(20) DEFAULT NULL, comment LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, ingredient_id INT NOT NULL, user_id INT NOT NULL, purchase_item_id INT DEFAULT NULL, order_item_id INT DEFAULT NULL, inventory_item_id INT DEFAULT NULL, INDEX idx_stock_movement_ingredient_created (ingredient_id, created_at), INDEX idx_stock_movement_type (type), UNIQUE INDEX uniq_stock_movement_order_item_ingredient (order_item_id, ingredient_id), INDEX IDX_BB1BC1B5933FE08C (ingredient_id), INDEX IDX_BB1BC1B5A76ED395 (user_id), INDEX IDX_BB1BC1B59B59827 (purchase_item_id), INDEX IDX_BB1BC1B5E415FB15 (order_item_id), INDEX IDX_BB1BC1B5536BF4A2 (inventory_item_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE supplier (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, contact_name VARCHAR(255) DEFAULT NULL, email VARCHAR(255) DEFAULT NULL, phone VARCHAR(50) DEFAULT NULL, address LONGTEXT DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE supplier_ingredient (id INT AUTO_INCREMENT NOT NULL, purchase_unit VARCHAR(10) DEFAULT NULL, last_price NUMERIC(12, 4) DEFAULT NULL, supplier_id INT NOT NULL, ingredient_id INT NOT NULL, UNIQUE INDEX uniq_supplier_ingredient (supplier_id, ingredient_id), INDEX IDX_A5EB5992ADD6D8C (supplier_id), INDEX IDX_A5EB599933FE08C (ingredient_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE user (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, role VARCHAR(20) NOT NULL, password VARCHAR(255) NOT NULL, active TINYINT NOT NULL, UNIQUE INDEX uniq_user_email (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE customer_order ADD CONSTRAINT FK_3B1CE6A3695B08DC FOREIGN KEY (dining_table_id) REFERENCES dining_table (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE customer_order ADD CONSTRAINT FK_3B1CE6A3E9F3D07E FOREIGN KEY (waiter_id) REFERENCES user (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE dish ADD CONSTRAINT FK_957D8CB812469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE ingredient ADD CONSTRAINT FK_6BAF78705F7AE988 FOREIGN KEY (external_product_id) REFERENCES external_product (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE inventory ADD CONSTRAINT FK_B12D4A36B03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE inventory_item ADD CONSTRAINT FK_55BDEA309EEA759 FOREIGN KEY (inventory_id) REFERENCES inventory (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE inventory_item ADD CONSTRAINT FK_55BDEA30933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE menu_section ADD CONSTRAINT FK_A5A86751CCD7E912 FOREIGN KEY (menu_id) REFERENCES menu (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE menu_section_option ADD CONSTRAINT FK_90407B2F98E57A8 FOREIGN KEY (menu_section_id) REFERENCES menu_section (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE menu_section_option ADD CONSTRAINT FK_90407B2148EB0CB FOREIGN KEY (dish_id) REFERENCES dish (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F098D9F6D38 FOREIGN KEY (order_id) REFERENCES customer_order (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F0960272618 FOREIGN KEY (parent_item_id) REFERENCES order_item (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F09148EB0CB FOREIGN KEY (dish_id) REFERENCES dish (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F09CCD7E912 FOREIGN KEY (menu_id) REFERENCES menu (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE purchase ADD CONSTRAINT FK_6117D13B2ADD6D8C FOREIGN KEY (supplier_id) REFERENCES supplier (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE purchase ADD CONSTRAINT FK_6117D13BB03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE purchase_item ADD CONSTRAINT FK_6FA8ED7D558FBEB9 FOREIGN KEY (purchase_id) REFERENCES purchase (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE purchase_item ADD CONSTRAINT FK_6FA8ED7D933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE recipe_item ADD CONSTRAINT FK_60007FC1148EB0CB FOREIGN KEY (dish_id) REFERENCES dish (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE recipe_item ADD CONSTRAINT FK_60007FC13DD9B8BA FOREIGN KEY (preparation_id) REFERENCES preparation (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE recipe_item ADD CONSTRAINT FK_60007FC1933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE recipe_item ADD CONSTRAINT FK_60007FC15C7DEAAE FOREIGN KEY (sub_preparation_id) REFERENCES preparation (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE stock_movement ADD CONSTRAINT FK_BB1BC1B5933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE stock_movement ADD CONSTRAINT FK_BB1BC1B5A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE stock_movement ADD CONSTRAINT FK_BB1BC1B59B59827 FOREIGN KEY (purchase_item_id) REFERENCES purchase_item (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE stock_movement ADD CONSTRAINT FK_BB1BC1B5E415FB15 FOREIGN KEY (order_item_id) REFERENCES order_item (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE stock_movement ADD CONSTRAINT FK_BB1BC1B5536BF4A2 FOREIGN KEY (inventory_item_id) REFERENCES inventory_item (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE supplier_ingredient ADD CONSTRAINT FK_A5EB5992ADD6D8C FOREIGN KEY (supplier_id) REFERENCES supplier (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE supplier_ingredient ADD CONSTRAINT FK_A5EB599933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id) ON DELETE RESTRICT');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE customer_order DROP FOREIGN KEY FK_3B1CE6A3695B08DC');
        $this->addSql('ALTER TABLE customer_order DROP FOREIGN KEY FK_3B1CE6A3E9F3D07E');
        $this->addSql('ALTER TABLE dish DROP FOREIGN KEY FK_957D8CB812469DE2');
        $this->addSql('ALTER TABLE ingredient DROP FOREIGN KEY FK_6BAF78705F7AE988');
        $this->addSql('ALTER TABLE inventory DROP FOREIGN KEY FK_B12D4A36B03A8386');
        $this->addSql('ALTER TABLE inventory_item DROP FOREIGN KEY FK_55BDEA309EEA759');
        $this->addSql('ALTER TABLE inventory_item DROP FOREIGN KEY FK_55BDEA30933FE08C');
        $this->addSql('ALTER TABLE menu_section DROP FOREIGN KEY FK_A5A86751CCD7E912');
        $this->addSql('ALTER TABLE menu_section_option DROP FOREIGN KEY FK_90407B2F98E57A8');
        $this->addSql('ALTER TABLE menu_section_option DROP FOREIGN KEY FK_90407B2148EB0CB');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F098D9F6D38');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F0960272618');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F09148EB0CB');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F09CCD7E912');
        $this->addSql('ALTER TABLE purchase DROP FOREIGN KEY FK_6117D13B2ADD6D8C');
        $this->addSql('ALTER TABLE purchase DROP FOREIGN KEY FK_6117D13BB03A8386');
        $this->addSql('ALTER TABLE purchase_item DROP FOREIGN KEY FK_6FA8ED7D558FBEB9');
        $this->addSql('ALTER TABLE purchase_item DROP FOREIGN KEY FK_6FA8ED7D933FE08C');
        $this->addSql('ALTER TABLE recipe_item DROP FOREIGN KEY FK_60007FC1148EB0CB');
        $this->addSql('ALTER TABLE recipe_item DROP FOREIGN KEY FK_60007FC13DD9B8BA');
        $this->addSql('ALTER TABLE recipe_item DROP FOREIGN KEY FK_60007FC1933FE08C');
        $this->addSql('ALTER TABLE recipe_item DROP FOREIGN KEY FK_60007FC15C7DEAAE');
        $this->addSql('ALTER TABLE stock_movement DROP FOREIGN KEY FK_BB1BC1B5933FE08C');
        $this->addSql('ALTER TABLE stock_movement DROP FOREIGN KEY FK_BB1BC1B5A76ED395');
        $this->addSql('ALTER TABLE stock_movement DROP FOREIGN KEY FK_BB1BC1B59B59827');
        $this->addSql('ALTER TABLE stock_movement DROP FOREIGN KEY FK_BB1BC1B5E415FB15');
        $this->addSql('ALTER TABLE stock_movement DROP FOREIGN KEY FK_BB1BC1B5536BF4A2');
        $this->addSql('ALTER TABLE supplier_ingredient DROP FOREIGN KEY FK_A5EB5992ADD6D8C');
        $this->addSql('ALTER TABLE supplier_ingredient DROP FOREIGN KEY FK_A5EB599933FE08C');
        $this->addSql('DROP TABLE category');
        $this->addSql('DROP TABLE customer_order');
        $this->addSql('DROP TABLE dining_table');
        $this->addSql('DROP TABLE dish');
        $this->addSql('DROP TABLE external_product');
        $this->addSql('DROP TABLE ingredient');
        $this->addSql('DROP TABLE inventory');
        $this->addSql('DROP TABLE inventory_item');
        $this->addSql('DROP TABLE menu');
        $this->addSql('DROP TABLE menu_section');
        $this->addSql('DROP TABLE menu_section_option');
        $this->addSql('DROP TABLE order_item');
        $this->addSql('DROP TABLE preparation');
        $this->addSql('DROP TABLE purchase');
        $this->addSql('DROP TABLE purchase_item');
        $this->addSql('DROP TABLE recipe_item');
        $this->addSql('DROP TABLE stock_movement');
        $this->addSql('DROP TABLE supplier');
        $this->addSql('DROP TABLE supplier_ingredient');
        $this->addSql('DROP TABLE user');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
