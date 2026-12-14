<?php

declare(strict_types=1);

namespace Bga\Games\kamisoris\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\kamisoris\Game;

class PlayCard extends GameState
{
    function __construct(
        protected Game $game,
    ) {
        parent::__construct($game,
            id: 10,
            type: StateType::ACTIVE_PLAYER,
        );
    }

    /**
     * Game state arguments, example content.
     *
     * This method returns some additional information that is very specific to the `PlayerTurn` game state.
     */
    public function getArgs(int $activePlayerNo): array {
        return [
            "playableCards" => $this->game->cardManager->getPlayableCards($activePlayerNo)->values(),
        ];
    }

    /**
     * Player action, example content.
     *
     * In this scenario, each time a player plays a card, this method will be called. This method is called directly
     * by the action trigger on the front side with `bgaPerformAction`.
     *
     * @throws UserException
     */

      #[PossibleAction]
      public function actPlayCard(int $id, int $activePlayerNo, array $args): string
      {
          // check if this is a possible move
          $card = array_find($args['playableCards'], fn($possibleCard) => $possibleCard->id === $id);
          if (!$card) {
              throw new UserException(clienttranslate("Impossible move"));
          }

          // Let's play the card
// Let's play the card
          $this->game->cardManager->playCard($activePlayerNo, $card);

// Notify all players
          $this->bga->notify->all("cardPlayed", clienttranslate('${player_name} plays a card'), [
              "player_id" => $this->game->getActivePlayerId(),
              "player_name" => $this->game->getActivePlayerName(),
              "player_no" => $activePlayerNo,
              "card" => $card,
          ]);

// Then, go to the next state
          return NextPlayer::class;
      }

    /**
     * Player action, example content.
     *
     * In this scenario, each time a player pass, this method will be called. This method is called directly
     * by the action trigger on the front side with `bgaPerformAction`.
     */


    /**
     * This method is called each time it is the turn of a player who has quit the game (= "zombie" player).
     * You can do whatever you want in order to make sure the turn of this player ends appropriately
     * (ex: play a random card).
     *
     * See more about Zombie Mode: https://en.doc.boardgamearena.com/Zombie_Mode
     *
     * Important: your zombie code will be called when the player leaves the game. This action is triggered
     * from the main site and propagated to the gameserver from a server, not from a browser.
     * As a consequence, there is no current player associated to this action. In your zombieTurn function,
     * you must _never_ use `getCurrentPlayerId()` or `getCurrentPlayerName()`,
     * but use the $playerId passed in parameter and $this->game->getPlayerNameById($playerId) instead.
     * @throws UserException
     */
    function zombie(int $playerNo, array $args): string
    {
        $zombieChoice = $this->getRandomZombieChoice($args['playableCards']);
        return $this->actPlayCard($zombieChoice->id, $playerNo, $args);
    }
}