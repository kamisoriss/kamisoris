<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * kamisoris implementation : © <Your name here> <Your email address here>
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * Game.php
 *
 * This is the main file for your game logic.
 *
 * In this PHP file, you are going to defines the rules of the game.
 */
declare(strict_types=1);

namespace Bga\Games\kamisoris;

use Bga\GameFramework\Actions\Debug;
use Bga\Games\kamisoris\Cards\CardLocation;
use Bga\Games\kamisoris\Cards\CardManager;
use Bga\Games\kamisoris\States\PlayCard;
use Bga\Games\kamisoris\States\GiveCards;
const SUITS = [
    1 => '♠',
    2 => '♥',
    3 => '♣',
    4 => '♦',
];

const VALUES = [
    2 => '2',
    3 => '3',
    4 => '4',
    5 => '5',
    6 => '6',
    7 => '7',
    8 => '8',
    9 => '9',
    10 => '10',
    11 => 'J',
    12 => 'Q',
    13 => 'K',
    14 => 'A'
];
class Game extends \Bga\GameFramework\Table
{
    public CardManager $cardManager;
    /**
     * Your global variables labels:
     *
     * Here, you can assign labels to global variables you are using for this game. You can use any number of global
     * variables with IDs between 10 and 99. If you want to store any type instead of int, use $this->globals instead.
     *
     * NOTE: afterward, you can get/set the global variables with `getGameStateValue`, `setGameStateInitialValue` or
     * `setGameStateValue` functions.
     */
    public function __construct()
    {
        parent::__construct();
        $this->cardManager = new CardManager($this);
        $this->bga->playerScore->setUseNo(true);
        $this->bga->notify->setUseNo(true);
        $this->bga->notify->alwaysMergePrivate();
        $this->bga->playerStats->setUseNo(true);
        $this->bga->notify->addDecorator(function (string $message, array $args)
        {
            if (isset($args['playerNo']) && !isset($args['player_name']) && str_contains($message, '${player_name}')) {
                $args['player_name'] = $this->getPlayerNameById($this->getPlayerIdByNo($args['playerNo']));
            }

            if (isset($args['card']) && !isset($args['card_name']) && str_contains($message, '${card_name}')) {
                $args['card_name'] = SUITS[$args['card']->suit] . VALUES[$args['card']->value];
            }

            return $args;
        });
    }

        /**
     * Compute and return the current game progression.
     *
     * The number returned must be an integer between 0 and 100.
     *
     * This method is called each time we are in a game state with the "updateGameProgression" property set to true.
     *
     * @return int
     */
    public function getGameProgression() {
        return $this->bga->playerScore->getMax();
    }

    /**
     * Migrate database.
     *
     * You don't have to care about this until your game has been published on BGA. Once your game is on BGA, this
     * method is called everytime the system detects a game running with your old database scheme. In this case, if you
     * change your database scheme, you just have to apply the needed changes in order to update the game database and
     * allow the game to continue to run with your new version.
     *
     * @param int $from_version
     * @return void
     */
    public function upgradeTableDb($from_version)
    {
//       if ($from_version <= 1404301345)
//       {
//            // ! important ! Use `DBPREFIX_<table_name>` for all tables
//
//            $sql = "ALTER TABLE `DBPREFIX_xxxxxxx` ....";
//            $this->applyDbUpgradeToAllDB( $sql );
//       }
//
//       if ($from_version <= 1405061421)
//       {
//            // ! important ! Use `DBPREFIX_<table_name>` for all tables
//
//            $sql = "CREATE TABLE `DBPREFIX_xxxxxxx` ....";
//            $this->applyDbUpgradeToAllDB( $sql );
//       }
    }

    /*
     * Gather all information about current game situation (visible by the current player).
     *
     * The method is called each time the game interface is displayed to a player, i.e.:
     *
     * - when the game starts
     * - when a player refreshes the game page (F5)
     */
    protected function getAllDatas(?int $currentPlayerNo): array
    {
        $result = [];
        // WARNING: We must only return information visible by the current player (using $currentPlayerId).
        $result['playedCards'] = $this->cardManager->getPlayedCards()->values();
        $result["players"] = array_map(
            static fn (array $player): array => [
                "id" => (int)$player["player_id"],
                "no" => (int)$player["player_no"],
            ],
            $this->loadPlayersBasicInfos(),
        );
        if ($currentPlayerNo !== null) {
            $result['hand'] = $this->cardManager->getPlayerHand($currentPlayerNo)->values();
        }
        return $result;
    }

    /**
     * This method is called only once, when a new game is launched. In this method, you must setup the game
     *  according to the game rules, so that the game is ready to be played.
     */
    protected function setupNewGame($players, $options = [])
    {
        $this->cardManager->initDb();

        // Set the colors of the players with HTML color code. The default below is red/green/blue/orange/brown. The
        // number of colors defined here must correspond to the maximum number of players allowed for the gams.
        $gameinfos = $this->getGameinfos();
        $default_colors = $gameinfos['player_colors'];

        $query_values = [];
        foreach ($players as $player_id => $player) {
            // Now you can access both $player_id and $player array
            $query_values[] = vsprintf("(%s, '%s', '%s')", [
                $player_id,
                array_shift($default_colors),
                addslashes($player["player_name"]),
            ]);
        }

        // Create players based on generic information.
        //
        // NOTE: You can add extra field on player table in the database (see dbmodel.sql) and initialize
        // additional fields directly here.
        static::DbQuery(
            sprintf(
                "INSERT INTO `player` (`player_id`, `player_color`, `player_name`) VALUES %s",
                implode(",", $query_values)
            )
        );

        $this->reattributeColorsBasedOnPreferences($players, $gameinfos["player_colors"]);
        $this->reloadPlayersBasicInfos();
        $this->bga->tableStats->init(['rounds'], 0);
        $this->bga->playerStats->init(['getQueenOfSpades', 'getHeart', 'getNoPoints'], 0);
        // Init global values with their initial values.

        // Init game statistics.
        //
        // NOTE: statistics used in this file must be defined in your `stats.inc.php` file.

        // Dummy content.
        // $this->tableStats->init('table_teststat1', 0);
        // $this->playerStats->init('player_teststat1', 0);
        $this->cardManager->setup();
        $this->cardManager->dealCards();

        return $this->redirectToNewRound(); // ✅ Au lieu de return GiveCards::class;

    }

    #[Debug(reload: true)]
    public function debug_almostEmptyHand(): void
    {
        $playerNos = array_values(array_map(fn($player) => (int)$player['player_no'], $this->loadPlayersBasicInfos()));

        foreach ($playerNos as $playerNo) {
            $hand = $this->cardManager->getPlayerHand($playerNo);
            $this->cardManager->items->moveItems($hand->slice(1), CardLocation::DECK);
        }
    }
    public function isPassingCardsVariantActivated(): bool {
        return boolval($this->bga->tableOptions->get(101));
    }
    public function redirectToNewRound(): string
    {
        return $this->isPassingCardsVariantActivated() ? GiveCards::class : PlayCard::class;
    }
}
