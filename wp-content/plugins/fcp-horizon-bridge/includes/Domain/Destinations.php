<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Destinations et expériences de Mon espace : les destinations de l'accueil du site, chacune avec
 * « À voir », « À vivre » et « Agenda ». Contenu tenu par la Maison dans la console (option fcp_destinations) :
 * ajouter, retirer, remplacer une activité ou un événement, masquer une destination.
 * Les adresses partenaires (tables, hôtels) ne sont pas ici : elles relèvent des adresses de la Maison (membres).
 */
final class Destinations
{
    public const OPTION = 'fcp_destinations';
    public const KINDS = ['voir' => 'À voir', 'vivre' => 'À vivre', 'agenda' => 'Agenda'];
    public const FAMILIES = ['france' => 'Paris et France', 'europe' => 'Europe', 'bresil' => 'Brésil', 'guyane' => 'Guyane', 'antilles' => 'Antilles'];
    private const IMG = 'https://www.frenchclassprestige.com/wp-content/uploads/2026/12/';
    private const MAX_ITEMS = 24;

    /** @return array<int,array<string,mixed>> */
    public static function all(bool $visibleOnly = false): array
    {
        $stored = get_option(self::OPTION);
        $list = is_array($stored) && $stored !== [] ? self::normalize($stored) : self::defaults();
        if (is_array($stored) && $stored !== []) {
            // Une destination enregistrée sans photo prend celle de la Maison quand elle existe.
            $img = array_column(self::defaults(), 'img', 'id');
            foreach ($list as &$d) {
                if ($d['img'] === '' && ($img[$d['id']] ?? '') !== '') {
                    $d['img'] = $img[$d['id']];
                }
            }
            unset($d);
        }
        return $visibleOnly ? array_values(array_filter($list, static fn (array $d): bool => !$d['hidden'] && $d['items'] !== [])) : $list;
    }

    /** @param array<int,mixed> $in @return array<int,array<string,mixed>> */
    public static function save(array $in): array
    {
        $list = self::normalize($in);
        update_option(self::OPTION, $list, false);
        return $list;
    }

    public static function reset(): void
    {
        delete_option(self::OPTION);
    }

    /** @param array<int,mixed> $in @return array<int,array<string,mixed>> */
    public static function normalize(array $in): array
    {
        $out = [];
        $seen = [];
        foreach ($in as $d) {
            if (!is_array($d)) {
                continue;
            }
            $id = substr(preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($d['id'] ?? ''))) ?? '', 0, 32);
            $name = self::txt($d['name'] ?? '', 60);
            if ($id === '' || $name === '' || isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $fam = (string) ($d['fam'] ?? '');
            $img = (string) ($d['img'] ?? '');
            $items = [];
            foreach (is_array($d['items'] ?? null) ? $d['items'] : [] as $i => $it) {
                if (!is_array($it) || count($items) >= self::MAX_ITEMS) {
                    continue;
                }
                $k = (string) ($it['k'] ?? '');
                $t = self::txt($it['t'] ?? '', 80);
                if (!isset(self::KINDS[$k]) || $t === '') {
                    continue;
                }
                $iid = substr(preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($it['id'] ?? ''))) ?? '', 0, 40);
                $items[] = ['id' => $iid !== '' ? $iid : $id . '-' . ($i + 1) . '-' . substr(md5($t), 0, 4), 'k' => $k, 't' => $t,
                    'd' => self::txt($it['d'] ?? '', 160), 'w' => self::txt($it['w'] ?? '', 40)];
            }
            $out[] = ['id' => $id, 'fam' => isset(self::FAMILIES[$fam]) ? $fam : 'france', 'name' => $name, 'sub' => self::txt($d['sub'] ?? '', 90),
                'img' => preg_match('#^https://[^\s"<>]+$#', $img) ? $img : '', 'hidden' => !empty($d['hidden']), 'items' => $items];
        }
        return $out;
    }

    private static function txt(mixed $v, int $max): string
    {
        $s = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags(is_scalar($v) ? (string) $v : '')) ?? '');
        return mb_substr($s, 0, $max);
    }

    /** Contenu de départ : lieux publics, expériences organisées sur demande, rendez-vous récurrents ou datés à la source. */
    public static function defaults(): array
    {
        $i = self::IMG;
        $v = static fn (string $t, string $d = '', string $w = ''): array => ['k' => 'voir', 't' => $t, 'd' => $d, 'w' => $w];
        $x = static fn (string $t, string $d = '', string $w = ''): array => ['k' => 'vivre', 't' => $t, 'd' => $d, 'w' => $w];
        $a = static fn (string $t, string $d = '', string $w = ''): array => ['k' => 'agenda', 't' => $t, 'd' => $d, 'w' => $w];
        $list = [
            ['id' => 'paris', 'fam' => 'france', 'name' => 'Paris', 'sub' => 'La Ville Lumière, à votre rythme', 'img' => $i . 'fcp-tour-eiffel.jpg', 'items' => [
                $v('Le musée du Louvre', 'De la Joconde aux appartements Napoléon III'), $v('Le musée d’Orsay', 'Les impressionnistes, dans une ancienne gare'),
                $v('La Sainte-Chapelle', 'Ses vitraux, parmi les plus beaux d’Europe'), $v('Montmartre et le Sacré-Cœur', 'Les ruelles des peintres et la vue sur Paris'),
                $x('Paris by night', 'La ville illuminée avec votre chauffeur'), $x('Une croisière privée sur la Seine', 'À bord d’un bateau rien que pour vous, sur demande'),
                $x('Shopping avenue Montaigne', 'Votre chauffeur vous attend entre chaque maison'),
                $a('Maison&Objet', 'Paris-Nord Villepinte', '14 – 18 janv. 2027'), $a('Paris Fashion Week Homme', 'Défilés dans tout Paris', '19 – 24 janv. 2027'),
                $a('Première Vision Paris', 'Paris-Nord Villepinte', '26 – 28 janv. 2027')]],
            ['id' => 'versailles', 'fam' => 'france', 'name' => 'Versailles', 'sub' => 'Le château, les jardins, le Trianon', 'img' => $i . 'fcp-versailles-grille.jpg', 'items' => [
                $v('Le château et la galerie des Glaces', 'Les grands appartements du Roi et de la Reine'), $v('Les jardins de Le Nôtre', 'Bosquets, bassins et Grand Canal'),
                $v('Le domaine de Trianon', 'Le Petit Trianon et le Hameau de la Reine'),
                $x('Versailles en privé, avec chauffeur', 'Une journée composée par la Maison, billets compris'),
                $a('Les Grandes Eaux musicales', 'Les fontaines en musique dans les jardins', 'D’avril à octobre')]],
            ['id' => 'loire', 'fam' => 'france', 'name' => 'Vallée de la Loire', 'sub' => 'Les châteaux de la Renaissance', 'img' => $i . 'fcp-chateaux-loire.jpg', 'items' => [
                $v('Le château de Chambord', 'Son escalier à double révolution'), $v('Le château de Chenonceau', 'Le château des Dames, posé sur le Cher'),
                $v('Amboise et le Clos Lucé', 'La dernière demeure de Léonard de Vinci'),
                $x('Une journée des châteaux, avec chauffeur', 'Deux ou trois châteaux et un déjeuner, au départ de Paris')]],
            ['id' => 'champagne', 'fam' => 'france', 'name' => 'Champagne', 'sub' => 'Reims, Épernay et leurs caves', 'img' => $i . 'fcp-champagne-vignes.jpg', 'items' => [
                $v('La cathédrale de Reims', 'Où étaient sacrés les rois de France'), $v('L’avenue de Champagne à Épernay', 'Les grandes maisons, côte à côte'),
                $x('Une visite privée de caves', 'Dégustation chez un vigneron, sur demande'), $x('Une journée en Champagne, avec chauffeur', 'Au départ de Paris, retour le soir')]],
            ['id' => 'normandie', 'fam' => 'france', 'name' => 'Normandie et Mont-Saint-Michel', 'sub' => 'L’abbaye, les plages du Débarquement, Étretat', 'img' => $i . 'fcp-mont-saint-michel.jpg', 'items' => [
                $v('Le Mont-Saint-Michel', 'L’abbaye au milieu de la baie'), $v('Les plages du Débarquement', 'Omaha Beach et le cimetière américain de Colleville'),
                $v('Les falaises d’Étretat', 'L’Aiguille et les arches de la côte d’Albâtre'),
                $x('Les plages du Débarquement, avec un guide', 'Une journée avec chauffeur et guide-conférencier, sur demande'),
                $a('Commémorations du Débarquement', 'Cérémonies sur les plages', 'Chaque année, autour du 6 juin')]],
            ['id' => 'giverny', 'fam' => 'france', 'name' => 'Giverny', 'sub' => 'La maison et les jardins de Monet', 'img' => $i . 'fcp-giverny.jpg', 'items' => [
                $v('La maison et les jardins de Claude Monet', 'Le jardin d’eau et ses nymphéas'), $v('Le musée des Impressionnismes', 'À quelques pas des jardins'),
                $x('Giverny en demi-journée, avec chauffeur', 'Au départ de Paris'), $a('Ouverture des jardins de Monet', 'Les jardins en fleurs', 'Du printemps à l’automne')]],
            ['id' => 'fontainebleau', 'fam' => 'france', 'name' => 'Fontainebleau', 'sub' => 'Le château des rois et sa forêt', 'img' => '', 'items' => [
                $v('Le château de Fontainebleau', 'Huit siècles d’histoire de France'), $v('La forêt de Fontainebleau', 'Ses rochers et ses sentiers'),
                $x('Fontainebleau et Barbizon, avec chauffeur', 'Le château, puis le village des peintres')]],
            ['id' => 'cote-azur', 'fam' => 'france', 'name' => 'Côte d’Azur et Monaco', 'sub' => 'Nice, Saint-Paul-de-Vence, Monaco', 'img' => $i . 'fcp-cote-azur-eze.jpg', 'items' => [
                $v('La promenade des Anglais', 'Nice, face à la baie des Anges'), $v('Saint-Paul-de-Vence', 'Le village perché des artistes'),
                $v('Èze', 'Le village suspendu au-dessus de la mer'), $v('Le Rocher et Monte-Carlo', 'Le palais princier, le casino'),
                $x('La Corniche, avec chauffeur', 'De Nice à Monaco par les trois corniches'),
                $a('Festival de Cannes', 'La Croisette', 'Chaque année en mai'), $a('Grand Prix de Monaco', 'Dans les rues de la Principauté', 'Chaque année au printemps')]],
            ['id' => 'geneve', 'fam' => 'europe', 'name' => 'Genève', 'sub' => 'Le lac, la vieille ville, l’horlogerie', 'img' => $i . 'fcp-geneve.jpg', 'items' => [
                $v('Le Jet d’eau', 'Le symbole de la ville, sur le Léman'), $v('La vieille ville', 'La cathédrale Saint-Pierre et ses ruelles'),
                $x('Une maison horlogère', 'Une visite privée, sur demande'), $x('Le tour du lac', 'Avec chauffeur, jusqu’à Lausanne et Montreux')]],
            ['id' => 'londres', 'fam' => 'europe', 'name' => 'Londres', 'sub' => 'Musées, quartiers et grands rendez-vous', 'img' => $i . 'fcp-londres-westminster.jpg', 'items' => [
                $v('Le British Museum', 'Les civilisations du monde entier'), $v('La Tour de Londres', 'Les joyaux de la Couronne'),
                $v('Mayfair et Notting Hill', 'Galeries, boutiques et maisons colorées'),
                $x('Londres avec chauffeur', 'Une journée composée par la Maison'), $a('Wimbledon', 'Le tournoi sur gazon', 'Chaque année, fin juin – juillet')]],
            ['id' => 'rio', 'fam' => 'bresil', 'name' => 'Rio de Janeiro', 'sub' => 'La baie, les plages, le Carnaval', 'img' => $i . 'fcp-rio.jpg', 'items' => [
                $v('Le Pain de Sucre', 'Le téléphérique depuis Urca, idéal au coucher du soleil'), $v('Le Christ Rédempteur', 'Au sommet du Corcovado'),
                $v('L’escalier Selarón', 'Ses carreaux colorés, à Lapa'), $v('Le Jardin botanique', 'Ses allées de palmiers impériaux'),
                $x('Rio vue du ciel', 'Un survol en hélicoptère, sur demande'), $x('Petrópolis, la cité impériale', 'Une journée avec chauffeur'),
                $a('Carnaval de Rio · défilés du Grupo Especial', 'Sambódromo da Marquês de Sapucaí', '7 – 9 févr. 2027'),
                $a('Défilé des Champions', 'Sambódromo · les six meilleures écoles', '13 févr. 2027'), $a('Réveillon de Copacabana', 'Feux d’artifice sur la plage', 'Chaque 31 décembre')]],
            ['id' => 'sao-paulo', 'fam' => 'bresil', 'name' => 'São Paulo', 'sub' => 'Affaires, gastronomie, art', 'img' => $i . 'fcp-sao-paulo.jpg', 'items' => [
                $v('L’avenue Paulista', 'Le cœur de la ville, piéton le dimanche'), $v('Le MASP', 'Le musée d’art, suspendu au-dessus de Paulista'),
                $v('Le parc Ibirapuera', 'Le poumon vert dessiné par Niemeyer'), $v('Le Mercado Municipal', 'Ses vitraux et son sandwich à la mortadelle'),
                $x('Une table d’exception', 'Réservation dans les grandes maisons de la ville, sur demande'), $x('Journée affaires avec chauffeur', 'Rendez-vous enchaînés, un seul véhicule à disposition'),
                $a('Grand Prix du Brésil de Formule 1', 'Circuit d’Interlagos', 'Novembre')]],
            ['id' => 'fortaleza', 'fam' => 'bresil', 'name' => 'Fortaleza', 'sub' => 'Le Ceará, ses plages et ses dunes', 'img' => $i . 'fcp-fortaleza-beira-mar.jpg', 'items' => [
                $v('La plage d’Iracema et sa promenade', 'Le front de mer au coucher du soleil'), $v('Le centre culturel Dragão do Mar', 'Musées, cinéma et terrasses'),
                $v('Le marché central', 'L’artisanat du Ceará, dentelles et hamacs'), $v('La plage du Futuro', 'Ses barracas, les pieds dans le sable'),
                $x('Canoa Quebrada', 'Falaises rouges et dunes, une journée avec chauffeur'), $x('Les plages de l’est', 'Morro Branco et ses sables colorés'),
                $a('Fortal', 'Le carnaval hors saison de Fortaleza', 'Juillet'), $a('Réveillon à Fortaleza', 'Feux d’artifice sur le front de mer', 'Chaque 31 décembre')]],
            ['id' => 'jericoacoara', 'fam' => 'bresil', 'name' => 'Jericoacoara', 'sub' => 'Le village entre dunes et lagunes', 'img' => $i . 'fcp-jericoacoara.jpg', 'items' => [
                $v('La dune du coucher de soleil', 'Le rendez-vous de tout le village, chaque soir'), $v('La Pedra Furada', 'L’arche de roche, à marée basse'),
                $v('La lagune du Paraíso', 'Eau turquoise et hamacs dans l’eau'), $v('La lagune Azul', 'Sa voisine, plus secrète'),
                $x('Transfert privé depuis Fortaleza', 'La route et les dunes en 4x4, sans attente'), $x('Les lagunes en buggy', 'Une journée avec guide, sur demande'),
                $a('La saison du vent', 'Kitesurf et windsurf dans les meilleures conditions', 'Juillet – janvier')]],
            ['id' => 'cumbuco', 'fam' => 'bresil', 'name' => 'Cumbuco', 'sub' => 'Le kitesurf aux portes de Fortaleza', 'img' => '', 'items' => [
                $v('Les dunes de Cumbuco', 'En buggy, au-dessus de l’océan'), $v('La lagune du Cauípe', 'Le spot des kitesurfeurs, eau plate et calme'),
                $v('Les jangadas', 'Les voiliers des pêcheurs, au retour sur la plage'),
                $x('Cours de kitesurf', 'Avec un moniteur partenaire, tous niveaux'), $x('Promenade en jangada', 'Une sortie en mer à la voile traditionnelle'),
                $a('La saison du vent', 'Les meilleures conditions de kitesurf', 'Juillet – janvier')]],
            ['id' => 'belem', 'fam' => 'bresil', 'name' => 'Belém', 'sub' => 'La porte de l’Amazonie', 'img' => $i . 'fcp-belem-ver-o-peso.jpg', 'items' => [
                $v('Le marché Ver-o-Peso', 'Le grand marché sur la baie, fruits et poissons d’Amazonie'), $v('L’Estação das Docas', 'Les anciens docks devenus promenade et restaurants'),
                $v('Le Theatro da Paz', 'L’opéra de l’âge d’or du caoutchouc'), $v('Le parc Mangal das Garças', 'Oiseaux et jardins au bord du fleuve'),
                $x('Les îles du fleuve en bateau', 'Une sortie privée sur les bras de l’Amazone'), $x('La cuisine du Pará', 'Tacacá, açaí et maniçoba, avec un guide gourmand'),
                $a('Círio de Nazaré', 'La grande procession de Belém', 'Deuxième dimanche d’octobre')]],
            ['id' => 'guyane', 'fam' => 'guyane', 'name' => 'Guyane', 'sub' => 'Cayenne, Kourou, les îles du Salut', 'img' => $i . 'fcp-cayenne-place-des-palmistes.jpg', 'items' => [
                $v('Le Centre spatial guyanais', 'À Kourou, la base de lancement de l’Europe'), $v('Les îles du Salut', 'L’île Royale et l’ancien bagne'),
                $v('La place des Palmistes', 'Le cœur de Cayenne'), $v('Le marais de Kaw', 'Caïmans et oiseaux, en pirogue'),
                $x('Assister à un lancement', 'Selon le calendrier des lancements, sur demande'),
                $a('Carnaval de Guyane', 'Parades et soirées Touloulou', 'De l’Épiphanie au mercredi des Cendres')]],
            ['id' => 'antilles', 'fam' => 'antilles', 'name' => 'Martinique et Guadeloupe', 'sub' => 'Volcans, plages et rhums', 'img' => $i . 'fcp-martinique.jpg', 'items' => [
                $v('La montagne Pelée', 'Le volcan du nord de la Martinique'), $v('La plage des Salines', 'Au sud de la Martinique'),
                $v('Le jardin de Balata', 'Fleurs et forêt tropicale, près de Fort-de-France'), $v('Les chutes du Carbet', 'Au cœur de la Basse-Terre, en Guadeloupe'),
                $v('La pointe des Châteaux', 'L’extrémité est de la Guadeloupe'),
                $x('La route des rhums', 'Distilleries et habitations, avec chauffeur'),
                $a('Carnaval', 'Défilés en Martinique et en Guadeloupe', 'Janvier – février')]],
        ];
        return self::normalize($list);
    }
}
