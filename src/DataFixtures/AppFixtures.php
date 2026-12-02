<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\DiningTable;
use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Entity\Menu;
use App\Entity\MenuSection;
use App\Entity\MenuSectionOption;
use App\Entity\Preparation;
use App\Entity\RecipeItem;
use App\Entity\Supplier;
use App\Entity\SupplierIngredient;
use App\Entity\User;
use App\Enum\Role;
use App\Enum\UnitOfMeasure;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $users = $this->loadUsers($manager);
        $this->loadTables($manager);
        $categories = $this->loadCategories($manager);
        $ingredients = $this->loadIngredients($manager);
        $preparations = $this->loadPreparations($manager, $ingredients);
        $dishes = $this->loadDishes($manager, $categories, $ingredients, $preparations);
        $this->loadMenus($manager, $dishes);
        $this->loadSuppliers($manager, $ingredients);

        $manager->flush();
    }

    /** @return array<string, User> */
    private function loadUsers(ObjectManager $manager): array
    {
        $defs = [
            ['gerant@restaurant.test', 'gerant123', Role::GERANT],
            ['serveur@restaurant.test', 'serveur123', Role::SERVEUR],
            ['cuisine@restaurant.test', 'cuisine123', Role::CUISINE],
        ];
        $users = [];
        foreach ($defs as [$email, $password, $role]) {
            $u = new User();
            $u->setEmail($email)->setRole($role)->setActive(true);
            $u->setPassword($this->passwordHasher->hashPassword($u, $password));
            $manager->persist($u);
            $users[$role->value] = $u;
        }
        return $users;
    }

    private function loadTables(ObjectManager $manager): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $t = (new DiningTable())->setNumber($i)->setSeats($i <= 4 ? 2 : ($i <= 8 ? 4 : 6))->setActive(true);
            $manager->persist($t);
        }
    }

    /** @return array<string, Category> */
    private function loadCategories(ObjectManager $manager): array
    {
        $names = ['Entrées', 'Plats', 'Desserts', 'Boissons', 'Menus enfants'];
        $out = [];
        foreach ($names as $i => $name) {
            $c = (new Category())->setName($name)->setPosition($i + 1);
            $manager->persist($c);
            $out[$name] = $c;
        }
        return $out;
    }

    /** @return array<string, Ingredient> */
    private function loadIngredients(ObjectManager $manager): array
    {
        $defs = [
            ['Farine', UnitOfMeasure::G, '10000', '2000', '0.0030'],
            ['Sucre', UnitOfMeasure::G, '8000', '1500', '0.0025'],
            ['Sel', UnitOfMeasure::G, '5000', '500', '0.0010'],
            ['Poivre', UnitOfMeasure::G, '2000', '200', '0.0100'],
            ['Huile d\'olive', UnitOfMeasure::ML, '5000', '1000', '0.0150'],
            ['Beurre', UnitOfMeasure::G, '3000', '500', '0.0120'],
            ['Lait', UnitOfMeasure::ML, '8000', '2000', '0.0015'],
            ['Crème', UnitOfMeasure::ML, '4000', '1000', '0.0060'],
            ['Oeuf', UnitOfMeasure::PIECE, '120', '24', '0.3500'],
            ['Tomate', UnitOfMeasure::G, '7000', '1500', '0.0040'],
            ['Oignon', UnitOfMeasure::G, '5000', '1000', '0.0020'],
            ['Ail', UnitOfMeasure::G, '1000', '200', '0.0080'],
            ['Poulet', UnitOfMeasure::G, '8000', '2000', '0.0180'],
            ['Boeuf haché', UnitOfMeasure::G, '6000', '1500', '0.0250'],
            ['Saumon', UnitOfMeasure::G, '4000', '1000', '0.0450'],
            ['Crevette', UnitOfMeasure::G, '3000', '800', '0.0500'],
            ['Riz', UnitOfMeasure::G, '10000', '2000', '0.0035'],
            ['Pâtes', UnitOfMeasure::G, '10000', '2000', '0.0030'],
            ['Pomme de terre', UnitOfMeasure::G, '12000', '3000', '0.0020'],
            ['Carotte', UnitOfMeasure::G, '5000', '1000', '0.0025'],
            ['Courgette', UnitOfMeasure::G, '4000', '1000', '0.0030'],
            ['Salade', UnitOfMeasure::G, '3000', '800', '0.0050'],
            ['Fromage râpé', UnitOfMeasure::G, '3000', '500', '0.0200'],
            ['Mozzarella', UnitOfMeasure::G, '2500', '500', '0.0220'],
            ['Parmesan', UnitOfMeasure::G, '1500', '300', '0.0350'],
            ['Pain burger', UnitOfMeasure::PIECE, '60', '12', '0.6000'],
            ['Pain', UnitOfMeasure::G, '5000', '1000', '0.0040'],
            ['Sauce tomate', UnitOfMeasure::ML, '5000', '1000', '0.0050'],
            ['Citron', UnitOfMeasure::PIECE, '40', '10', '0.5000'],
            ['Chocolat', UnitOfMeasure::G, '2500', '500', '0.0300'],
            ['Vanille', UnitOfMeasure::G, '300', '50', '0.0800'],
            ['Café', UnitOfMeasure::G, '2000', '400', '0.0400'],
            ['Eau minérale', UnitOfMeasure::ML, '20000', '5000', '0.0008'],
            ['Jus d\'orange', UnitOfMeasure::ML, '8000', '2000', '0.0030'],
            ['Thon', UnitOfMeasure::G, '3000', '600', '0.0300'],
            ['Haricot vert', UnitOfMeasure::G, '4000', '1000', '0.0060'],
            ['Champignon', UnitOfMeasure::G, '3000', '600', '0.0100'],
            ['Basilic', UnitOfMeasure::G, '300', '50', '0.0500'],
            ['Persil', UnitOfMeasure::G, '300', '50', '0.0400'],
            ['Citron confit', UnitOfMeasure::G, '500', '100', '0.0200'],
            ['Olive', UnitOfMeasure::G, '2000', '400', '0.0120'],
            ['Feta', UnitOfMeasure::G, '1500', '300', '0.0250'],
            ['Pomme', UnitOfMeasure::G, '5000', '1000', '0.0040'],
            ['Banane', UnitOfMeasure::G, '4000', '800', '0.0035'],
            ['Fraise', UnitOfMeasure::G, '2000', '500', '0.0150'],
            ['Miel', UnitOfMeasure::G, '1500', '300', '0.0200'],
            ['Levure', UnitOfMeasure::G, '500', '100', '0.0150'],
            ['Lentille', UnitOfMeasure::G, '4000', '1000', '0.0045'],
            ['Avocat', UnitOfMeasure::PIECE, '30', '8', '1.2000'],
            ['Tortilla', UnitOfMeasure::PIECE, '50', '10', '0.8000'],
        ];
        $out = [];
        // Allergens of the 14 EU reference allergens present in the demo catalogue.
        // Any ingredient not listed is explicitly declared without allergen below.
        $allergens = [
            'Farine' => ['Gluten'],
            'Pâtes' => ['Gluten'],
            'Pain' => ['Gluten'],
            'Pain burger' => ['Gluten', 'Sésame'],
            'Beurre' => ['Lait'],
            'Lait' => ['Lait'],
            'Crème' => ['Lait'],
            'Fromage râpé' => ['Lait'],
            'Mozzarella' => ['Lait'],
            'Parmesan' => ['Lait'],
            'Feta' => ['Lait'],
            'Oeuf' => ['Oeuf'],
            'Saumon' => ['Poisson'],
            'Thon' => ['Poisson'],
            'Crevette' => ['Crustacés'],
            'Chocolat' => ['Lait', 'Soja'],
        ];
        // Left without any allergen data on purpose: the demo shows an
        // incomplete dish, which must never be read as "no allergen" (BR-20).
        $undeclared = ['Tortilla'];

        foreach ($defs as [$name, $unit, $stock, $min, $cost]) {
            $i = (new Ingredient())
                ->setName($name)
                ->setBaseUnit($unit)
                ->setCurrentStock($stock . '.0000')
                ->setMinStock($min . '.0000')
                ->setAvgUnitCost($cost)
                ->setActive(true);
            if (!in_array($name, $undeclared, true)) {
                $i->setManualAllergens($allergens[$name] ?? []);
            }
            $manager->persist($i);
            $out[$name] = $i;
        }
        return $out;
    }

    /** @return array<string, Preparation> */
    private function loadPreparations(ObjectManager $manager, array $ingredients): array
    {
        $sauceTomate = (new Preparation())->setName('Sauce tomate maison')->setYieldQuantity('1000')->setYieldUnit(UnitOfMeasure::ML)
            ->setInstructions('Cuire tomates, oignon, ail, basilic.');
        $this->addPrepItem($manager, $sauceTomate, $ingredients['Tomate'], '800', UnitOfMeasure::G);
        $this->addPrepItem($manager, $sauceTomate, $ingredients['Oignon'], '100', UnitOfMeasure::G);
        $this->addPrepItem($manager, $sauceTomate, $ingredients['Ail'], '20', UnitOfMeasure::G);
        $this->addPrepItem($manager, $sauceTomate, $ingredients['Basilic'], '10', UnitOfMeasure::G);
        $this->addPrepItem($manager, $sauceTomate, $ingredients['Huile d\'olive'], '30', UnitOfMeasure::ML);
        $manager->persist($sauceTomate);

        $patePizza = (new Preparation())->setName('Pâte à pizza')->setYieldQuantity('1200')->setYieldUnit(UnitOfMeasure::G)
            ->setInstructions('Pétrir farine, eau, levure, sel; repos.');
        $this->addPrepItem($manager, $patePizza, $ingredients['Farine'], '800', UnitOfMeasure::G);
        $this->addPrepItem($manager, $patePizza, $ingredients['Eau minérale'], '400', UnitOfMeasure::ML);
        $this->addPrepItem($manager, $patePizza, $ingredients['Levure'], '20', UnitOfMeasure::G);
        $this->addPrepItem($manager, $patePizza, $ingredients['Sel'], '10', UnitOfMeasure::G);
        $manager->persist($patePizza);

        $cremeVanille = (new Preparation())->setName('Crème vanille')->setYieldQuantity('800')->setYieldUnit(UnitOfMeasure::ML)
            ->setInstructions('Chauffer lait/crème, infuser vanille, lier.');
        $this->addPrepItem($manager, $cremeVanille, $ingredients['Lait'], '400', UnitOfMeasure::ML);
        $this->addPrepItem($manager, $cremeVanille, $ingredients['Crème'], '300', UnitOfMeasure::ML);
        $this->addPrepItem($manager, $cremeVanille, $ingredients['Sucre'], '80', UnitOfMeasure::G);
        $this->addPrepItem($manager, $cremeVanille, $ingredients['Vanille'], '5', UnitOfMeasure::G);
        $manager->persist($cremeVanille);

        return [
            'Sauce tomate maison' => $sauceTomate,
            'Pâte à pizza' => $patePizza,
            'Crème vanille' => $cremeVanille,
        ];
    }

    private function addPrepItem(ObjectManager $manager, Preparation $prep, Ingredient $ingredient, string $qty, UnitOfMeasure $unit): void
    {
        $item = (new RecipeItem())->setPreparation($prep)->setIngredient($ingredient)->setQuantity($qty . '.0000')->setUnit($unit);
        $prep->addRecipeItem($item);
        $manager->persist($item);
    }

    private function addDishItem(ObjectManager $manager, Dish $dish, Ingredient $ingredient, string $qty, UnitOfMeasure $unit): void
    {
        $item = (new RecipeItem())->setDish($dish)->setIngredient($ingredient)->setQuantity($qty . '.0000')->setUnit($unit);
        $dish->addRecipeItem($item);
        $manager->persist($item);
    }

    private function addDishPrepItem(ObjectManager $manager, Dish $dish, Preparation $prep, string $qty, UnitOfMeasure $unit): void
    {
        $item = (new RecipeItem())->setDish($dish)->setSubPreparation($prep)->setQuantity($qty . '.0000')->setUnit($unit);
        $dish->addRecipeItem($item);
        $manager->persist($item);
    }

    /** @return array<string, Dish> */
    private function loadDishes(ObjectManager $manager, array $categories, array $ingredients, array $preparations): array
    {
        $defs = [
            ['Salade César', 'Entrées', '45.0000', 10, [['Salade', '120', 'G'], ['Poulet', '80', 'G'], ['Parmesan', '20', 'G'], ['Pain', '30', 'G']]],
            ['Soupe de légumes', 'Entrées', '35.0000', 15, [['Carotte', '100', 'G'], ['Pomme de terre', '120', 'G'], ['Oignon', '40', 'G'], ['Eau minérale', '300', 'ML']]],
            ['Bruschetta tomate', 'Entrées', '38.0000', 8, [['Pain', '80', 'G'], ['Tomate', '100', 'G'], ['Basilic', '5', 'G'], ['Huile d\'olive', '10', 'ML']]],
            ['Salade grecque', 'Entrées', '42.0000', 10, [['Tomate', '100', 'G'], ['Feta', '60', 'G'], ['Olive', '30', 'G'], ['Oignon', '30', 'G']]],
            ['Burger classique', 'Plats', '75.0000', 15, [['Pain burger', '1', 'PIECE'], ['Boeuf haché', '150', 'G'], ['Tomate', '40', 'G'], ['Salade', '20', 'G'], ['Fromage râpé', '20', 'G']]],
            ['Poulet rôti', 'Plats', '85.0000', 25, [['Poulet', '220', 'G'], ['Pomme de terre', '180', 'G'], ['Huile d\'olive', '15', 'ML'], ['Sel', '3', 'G']]],
            ['Saumon grillé', 'Plats', '120.0000', 18, [['Saumon', '180', 'G'], ['Citron', '1', 'PIECE'], ['Haricot vert', '120', 'G'], ['Beurre', '15', 'G']]],
            ['Pâtes bolognaise', 'Plats', '70.0000', 20, [['Pâtes', '160', 'G'], ['Boeuf haché', '120', 'G'], ['Sauce tomate', '120', 'ML'], ['Parmesan', '15', 'G']]],
            ['Pizza margherita', 'Plats', '65.0000', 20, [['Mozzarella', '100', 'G'], ['Basilic', '5', 'G']], [['Pâte à pizza', '250', 'G'], ['Sauce tomate maison', '80', 'ML']]],
            ['Risotto champignons', 'Plats', '78.0000', 25, [['Riz', '140', 'G'], ['Champignon', '120', 'G'], ['Crème', '60', 'ML'], ['Parmesan', '20', 'G']]],
            ['Tacos poulet', 'Plats', '68.0000', 15, [['Tortilla', '2', 'PIECE'], ['Poulet', '120', 'G'], ['Tomate', '50', 'G'], ['Salade', '30', 'G']]],
            ['Curry de crevettes', 'Plats', '110.0000', 20, [['Crevette', '160', 'G'], ['Lait', '120', 'ML'], ['Riz', '120', 'G'], ['Oignon', '40', 'G']]],
            ['Salade de thon', 'Plats', '72.0000', 10, [['Thon', '120', 'G'], ['Salade', '100', 'G'], ['Tomate', '60', 'G'], ['Olive', '20', 'G']]],
            ['Lentilles végétariennes', 'Plats', '60.0000', 25, [['Lentille', '150', 'G'], ['Carotte', '80', 'G'], ['Oignon', '50', 'G'], ['Tomate', '80', 'G']]],
            ['Tiramisu', 'Desserts', '45.0000', 15, [['Crème', '120', 'ML'], ['Café', '20', 'G'], ['Sucre', '30', 'G'], ['Oeuf', '1', 'PIECE']]],
            ['Mousse chocolat', 'Desserts', '40.0000', 15, [['Chocolat', '80', 'G'], ['Crème', '100', 'ML'], ['Sucre', '20', 'G']]],
            ['Salade de fruits', 'Desserts', '35.0000', 10, [['Pomme', '100', 'G'], ['Banane', '80', 'G'], ['Fraise', '80', 'G'], ['Miel', '15', 'G']]],
            ['Crème brûlée', 'Desserts', '42.0000', 20, [['Sucre', '20', 'G']], [['Crème vanille', '150', 'ML']]],
            ['Eau minérale 50cl', 'Boissons', '10.0000', 1, [['Eau minérale', '500', 'ML']]],
            ['Jus d\'orange frais', 'Boissons', '18.0000', 3, [['Jus d\'orange', '300', 'ML']]],
        ];

        $unitMap = ['G' => UnitOfMeasure::G, 'ML' => UnitOfMeasure::ML, 'PIECE' => UnitOfMeasure::PIECE, 'KG' => UnitOfMeasure::KG, 'L' => UnitOfMeasure::L];
        $out = [];
        foreach ($defs as $d) {
            [$name, $cat, $price, $minutes, $ings, $prepItems] = array_pad($d, 6, []);
            $dish = (new Dish())
                ->setName($name)
                ->setCategory($categories[$cat])
                ->setPrice($price)
                ->setPreparationMinutes($minutes)
                ->setActive(true)
                ->setDescription($name . ' - plat de démonstration.')
                ->setInstructions('Préparer et servir ' . strtolower($name) . '.');
            $manager->persist($dish);
            foreach ($ings as [$ingName, $qty, $unit]) {
                $this->addDishItem($manager, $dish, $ingredients[$ingName], $qty, $unitMap[$unit]);
            }
            foreach ($prepItems as [$prepName, $qty, $unit]) {
                $this->addDishPrepItem($manager, $dish, $preparations[$prepName], $qty, $unitMap[$unit]);
            }
            $out[$name] = $dish;
        }
        return $out;
    }

    private function loadMenus(ObjectManager $manager, array $dishes): void
    {
        $menu1 = (new Menu())->setName('Menu Déjeuner')->setPrice('95.0000')->setActive(true);
        $manager->persist($menu1);
        $s1 = (new MenuSection())->setMenu($menu1)->setName('Entrée')->setPosition(1);
        $s2 = (new MenuSection())->setMenu($menu1)->setName('Plat')->setPosition(2);
        $s3 = (new MenuSection())->setMenu($menu1)->setName('Dessert')->setPosition(3);
        foreach ([$s1,$s2,$s3] as $s) { $menu1->getSections()->add($s); $s->setMenu($menu1); $manager->persist($s); }
        foreach (['Salade César','Soupe de légumes'] as $n) { $o = (new MenuSectionOption())->setMenuSection($s1)->setDish($dishes[$n]); $s1->getOptions()->add($o); $manager->persist($o); }
        foreach (['Burger classique','Pâtes bolognaise'] as $n) { $o = (new MenuSectionOption())->setMenuSection($s2)->setDish($dishes[$n]); $s2->getOptions()->add($o); $manager->persist($o); }
        foreach (['Mousse chocolat','Salade de fruits'] as $n) { $o = (new MenuSectionOption())->setMenuSection($s3)->setDish($dishes[$n]); $s3->getOptions()->add($o); $manager->persist($o); }

        $menu2 = (new Menu())->setName('Menu Gourmet')->setPrice('140.0000')->setActive(true);
        $manager->persist($menu2);
        $g1 = (new MenuSection())->setMenu($menu2)->setName('Entrée')->setPosition(1);
        $g2 = (new MenuSection())->setMenu($menu2)->setName('Plat')->setPosition(2);
        $g3 = (new MenuSection())->setMenu($menu2)->setName('Dessert')->setPosition(3);
        foreach ([$g1,$g2,$g3] as $s) { $menu2->getSections()->add($s); $s->setMenu($menu2); $manager->persist($s); }
        foreach (['Salade grecque','Bruschetta tomate'] as $n) { $o = (new MenuSectionOption())->setMenuSection($g1)->setDish($dishes[$n]); $g1->getOptions()->add($o); $manager->persist($o); }
        foreach (['Saumon grillé','Risotto champignons'] as $n) { $o = (new MenuSectionOption())->setMenuSection($g2)->setDish($dishes[$n]); $g2->getOptions()->add($o); $manager->persist($o); }
        foreach (['Tiramisu','Crème brûlée'] as $n) { $o = (new MenuSectionOption())->setMenuSection($g3)->setDish($dishes[$n]); $g3->getOptions()->add($o); $manager->persist($o); }
    }

    private function loadSuppliers(ObjectManager $manager, array $ingredients): void
    {
        $suppliers = [
            ['Metro Maroc', 'Ahmed Benali', 'metro@suppliers.test', '0520000001', 'Casablanca'],
            ['Fresh Foods', 'Sara El Amrani', 'fresh@suppliers.test', '0520000002', 'Rabat'],
            ['Primeur Atlas', 'Youssef Idrissi', 'atlas@suppliers.test', '0520000003', 'Agadir'],
        ];
        $objs = [];
        foreach ($suppliers as [$name,$contact,$email,$phone,$addr]) {
            $s = (new Supplier())->setName($name)->setContactName($contact)->setEmail($email)->setPhone($phone)->setAddress($addr);
            $manager->persist($s);
            $objs[] = $s;
        }

        $map = [
            ['Metro Maroc', 'Farine', UnitOfMeasure::KG, '3.0000'],
            ['Metro Maroc', 'Sucre', UnitOfMeasure::KG, '2.5000'],
            ['Metro Maroc', 'Lait', UnitOfMeasure::L, '1.5000'],
            ['Metro Maroc', 'Huile d\'olive', UnitOfMeasure::L, '15.0000'],
            ['Fresh Foods', 'Poulet', UnitOfMeasure::KG, '18.0000'],
            ['Fresh Foods', 'Boeuf haché', UnitOfMeasure::KG, '25.0000'],
            ['Fresh Foods', 'Saumon', UnitOfMeasure::KG, '45.0000'],
            ['Primeur Atlas', 'Tomate', UnitOfMeasure::KG, '4.0000'],
            ['Primeur Atlas', 'Salade', UnitOfMeasure::KG, '5.0000'],
            ['Primeur Atlas', 'Pomme de terre', UnitOfMeasure::KG, '2.0000'],
        ];
        $byName = [];
        foreach ($objs as $s) { $byName[$s->getName()] = $s; }
        foreach ($map as [$sName, $iName, $unit, $price]) {
            $si = (new SupplierIngredient())->setSupplier($byName[$sName])->setIngredient($ingredients[$iName])->setPurchaseUnit($unit)->setLastPrice($price);
            $manager->persist($si);
        }
    }
}
