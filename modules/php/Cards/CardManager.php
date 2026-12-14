<?php
declare(strict_types=1);

namespace Bga\Games\kamisoris\Cards;

use Bga\GameFramework\Components\ItemManager\ItemManager;
use Bga\GameFramework\Components\ItemManager\ItemLocation;
use Bga\GameFramework\Helpers\Collection;
use Bga\Games\kamisoris\Game;

final class CardLocation {
    public const string DECK = 'deck';
    public const string HAND = 'hand';
    const string PLAYED = 'played';

    private function __construct() {}
}

class CardManager {
    const string TRICK_SUIT = 'TrickSuit';

    /** @var ItemManager<Card> */
    public ItemManager $items;

    private \Bga\GameFramework\Bga $bga;

    function __construct(
        protected Game $game,
    ) {
        $this->bga = $game->bga;

        $this->items = $this->bga->itemManagerFactory->createItemManager(
            Card::class,
            locations: [
                new ItemLocation(CardLocation::DECK),
                new ItemLocation(CardLocation::HAND),
                new ItemLocation(CardLocation::PLAYED),

            ],
        );
    }

    /**
     * Create the table for the items, based on the item class #[Item].
     */
    public function initDb(): void {
        $this->items->initDb();
    }
    /**
     * Creates the 52 cards.
     */
    public function setup() {

        $cards = [];
        foreach ([1, 2, 3, 4] as $suit) { // spade, heart, diamond, club
            for ($value = 2; $value <= 14; $value++) { // 2, 3, 4, ... K, A
                $cards[] = ['location' => 'deck', 'suit' => $suit, 'value' => $value];
            }
        }

        $this->items->createItems($cards);
        // shuffle the cards in the deck
        $this->items->shuffle(CardLocation::DECK);
    }

    /**
     * Deal cards to player hands.
     */
    public function dealCards() {
        $playerNos = array_values(array_map(fn($player) => (int)$player['player_no'], $this->game->loadPlayersBasicInfos()));
        $cardsPerPlayer = intdiv($this->items->countItemsInLocation(CardLocation::DECK), count($playerNos));

        foreach ($playerNos as $playerNo) {
            // give this player $cardsPerPlayer (from the shuffled deck to the player hand)
            $this->items->pickItems($cardsPerPlayer, [CardLocation::DECK], [CardLocation::HAND, $playerNo]);
        }
    }

    /**
     * @param int $playerNo
     * @return Collection
     */
    public function getPlayerHand(int $playerNo): Collection
    {
        return $this->items->getItemsInLocation([CardLocation::HAND, $playerNo]);
    }
    /**
     * @return Collection<Card>
     */
    public function getPlayableCards(int $playerNo): Collection {
        // Get all data needed to check playable cards at the moment
        $currentTrickSuit = $this->bga->globals->get(self::TRICK_SUIT, null);
        $hand = $this->getPlayerHand($playerNo);

        $playableCards = $hand->filter(fn($card) => $currentTrickSuit === null || $card->suit === $currentTrickSuit);

        if (!$playableCards->isEmpty()) {
            // we can play the required suit
            return $playableCards;
        }
        // we can't, so play any card
        return $hand;

    }
    /**
     * @return Collection<Card>
     */
    public function getPlayedCards(): Collection {
        return $this->items->getItemsInLocation([CardLocation::PLAYED]);
    }
    /**
     * Play a card and update the trick suit if necessary
     *
     * @param int $playerNo
     * @param Card $card
     */
    public function playCard(int $playerNo, Card $card): void {
        $this->items->moveItem($card, [CardLocation::PLAYED, $playerNo]);

        if ($this->bga->globals->get(self::TRICK_SUIT, null) === null) {
            $this->bga->globals->set(self::TRICK_SUIT, $card->suit);
        }
    }
}