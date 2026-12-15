/**
 * @typedef {Object} Card
 * @property {number} id
 * @property {number} suit
 * @property {number} value
 */

/**
 * @typedef {Gamedatas<Player> & {
 *     hand: Card[]
 * }} HeartsGamedatas
 */

/**
 * @typedef {Object} PlayCardArgs
 * @property {Card[]} playableCards
 */

/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * kamisoris implementation : © <Your name here> <Your email address here>
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 * 
 * In this file, you are describing the logic of your user interface, in Javascript language.
 *
 */

// To use the BGA libs, save their latest .d.ts files at the root of your game.
// Documentation and demos:
// https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/bga-animations/
// https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/bga-cards/
// Uncomment the following lines to load the libraries with their types:
// /** @type {typeof globalThis.BgaAnimations} */
// const BgaAnimations = await globalThis.importEsmLib('bga-animations', '1.x');
// /** @type {typeof globalThis.BgaCards} */
// const BgaCards = await globalThis.importEsmLib('bga-cards', '1.x');

/**
 * @typedef {Player & {
 *   id: number,
 *   no: number,
 *   energy: number
 * }} kamisorisPlayer
 */
/**
 * @typedef {Gamedatas<kamisorisPlayer> & {
 * }} kamisorisGamedatas
 */
/**
* @typedef {Object} PlayCardArgs
* @property {number[]} playableCardsIds
*/

/**
 * We create one State class per declared state on the PHP side, to handle all state specific code here.
 * onEnteringState, onLeavingState and onPlayerActivationChange are predefined names that will be called by the framework.
 * When executing code in this state, you can access the args using this.args
 */
/** @type {typeof globalThis.BgaAnimations} */
const BgaAnimations = await globalThis.importEsmLib('bga-animations', '1.x');
/** @type {typeof globalThis.BgaCards} */
const BgaCards = await globalThis.importEsmLib('bga-cards', '1.x');
class CardManager extends BgaCards.Manager {

    constructor(game) {
        super({
            animationManager: game.animationManager,
            type: 'hearts-card',
            setupFrontDiv: (card, div) => {
                // (nx, ny) : indices in sprite
                var nx = card.value - 2;
                var ny = card.suit - 1;
                div.style.backgroundPosition = `${nx * 100 / 12}% ${ny * 100 / 3}%`;
            },
            cardWidth: 84,
            cardHeight: 117,
            cardBorderRadius: '4px',
            isCardVisible: (card) => !!card.suit,
        });
    }
}
class PlayCard {
    /** @type {PlayCardArgs} */
    args;


    constructor(game, bga) {

        this.game = game;
        this.bga = bga;
    }

    /**
     * This method is called each time we are entering the game state. You can use this method to perform some user interface changes at this moment.
     * 
     * @param {PlayCardArgs} args 
     * @param {boolean} isCurrentPlayerActive 
     */

    onEnteringState(args, isCurrentPlayerActive) {
        this.bga.statusBar.setTitle(isCurrentPlayerActive ? 
            _('${you} must play a card') :
            _('${actplayer} Must play a card')
        );
        if (isCurrentPlayerActive) {
            this.game.playerHand.setSelectionMode('single', args.playableCards);
            this.bga.statusBar.addActionButton(
                _(' play a card'),
                () => this.bga.actions.performAction("actPlayCard", {id: 1}),
            );
        }
    }

    /**
     * This method is called each time we are leaving the game state. You can use this method to perform some user interface changes at this moment.
     * 
     * @param {PlayCardArgs} args 
     * @param {boolean} isCurrentPlayerActive 
     */
    onLeavingState(args, isCurrentPlayerActive)
    {
        if (isCurrentPlayerActive) {
            this.game.playerHand.setSelectionMode('none');
        }
    }

    /**
     * This method is called each time the current player becomes active or inactive in a MULTIPLE_ACTIVE_PLAYER state. You can use this method to perform some user interface changes at this moment.
     * on MULTIPLE_ACTIVE_PLAYER states, you may want to call this function in onEnteringState using `this.onPlayerActivationChange(args, isCurrentPlayerActive)` at the end of onEnteringState.
     * If your state is not a MULTIPLE_ACTIVE_PLAYER one, you can delete this function.
     * 
     * @param {PlayCardArgs} args 
     * @param {boolean} isCurrentPlayerActive 
     */
    onPlayerActivationChange(args, isCurrentPlayerActive) {
    }

    /**
     * When the player clicks on a card in their hand.
     *
     * @param {Card} card
     */
    onPlayCard(card) {
        if (!this.args.playableCards.find(c => c.id === card.id)) {
            return;
        }
        this.bga.actions.performAction("actPlayCard", { id: card.id });
    }
}
class GiveCards {
    /**
     * @param {GiveCards} game
     * @param {Bga} bga
     */
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
    }

        onPlayerActivationChange(args, isCurrentPlayerActive) {
            this.bga.statusBar.setTitle(isCurrentPlayerActive ?
                _('${you} must choose 3 cards to give to the player on your left') :
                _('All players must choose 3 cards to give to the player on their left')
            );

            if (this.game.playerHand) {
                this.game.playerHand.setSelectionMode(isCurrentPlayerActive ? 'multiple' : 'none');
                if (isCurrentPlayerActive) {
                    this.button = this.bga.statusBar.addActionButton(
                        _('Give the 3 selected cards'),
                        () => this.bga.actions.performAction('actGiveCards', {ids: this.game.playerHand.getSelection().map(card => card.id)}),
                        {disabled: this.game.playerHand.getSelection().length !== 3}
                    );
                }
            }
    }
    /**
     * When the player selects cards in their hand.
     *
     * @param {Card[]} selectedCards
     */
    onCardSelectionChange(selectedCards) {
        if (this.button) {
            this.button.disabled = selectedCards.length !== 3;
        }
    }
}
export class Game {
    playedCards = [];

    /** @type {CardManager} */
    cardManager;

    /**
     * @param {Bga} bga
     */
    constructor(bga) {
        console.log('kamisoris constructor');
        this.bga = bga;
        // Declare the State classes
        this.PlayCard = new PlayCard(this, bga);
        this.bga.states.register('PlayCard', this.PlayCard);
        this.GiveCards = new GiveCards(this, bga);
        this.bga.states.register('GiveCards', this.GiveCards);

        // Uncomment the next line to show debug informations about state changes in the console. Remove before going to production!
         this.bga.states.logger = console.log;
            
        // Here, you can init the global variables of your user interface
        // Example:
        // this.myGlobalValue = 0;
    }
    
    /*
        setup:
        
        This method must set up the game user interface according to current game situation specified
        in parameters.
        
        The method is called each time the game interface is displayed to a player, ie:
        _ when the game starts
        _ when a player refreshes the game page (F5)
        
        "gamedatas" argument contains all datas retrieved by your "getAllDatas" PHP method.
    */
    
    /**
     * @param {kamisorisGamedatas} gamedatas
     */
    setup(gamedatas) {
        this.animationManager = new BgaAnimations.Manager({
            animationsActive: () => this.bga.gameui.bgaAnimationsActive(),
        });
        this.cardManager = new CardManager(this);
        console.log("Starting game setup", gamedatas);
        this.gamedatas = gamedatas;

        // Example to add a div on the game area
        // Example to add a div on the game area
        this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', `
            <div id="player-tables"></div>
        `);

        // Initialisation du tableau qui contiendra les zones de cartes jouées
        this.playedCards = [];
        this.voids = [];
        // Setting up player zones
        Object.values(gamedatas.players).forEach(player => {
            const playerNo = this.bga.players.getPlayerNoById(Number(player.id));
            document.getElementById('player-tables').insertAdjacentHTML('beforeend', `
                <div id="player-${playerNo}-zone" class="player-table whiteblock">
                    <strong>${this.bga.players.getFormattedPlayerName(Number(player.id))}</strong>
                    <div id="player-${playerNo}-played-card" class="played-card"></div>
                </div>
            `);
            /**
             * @typedef {Object} Card
             * @property {number} id
             * @property {number} locationArg
             * @property {number} suit
             * @property {number} value
             */

            /**
             * @typedef {Gamedatas<Player> & {
             *     hand: Card[]
             *     playedCards: Card[]
             * }} HeartsGamedatas
             */
            this.voids[playerNo] = new BgaCards.VoidStock(this.cardManager, document.querySelector(`#player-${playerNo}-zone strong`));
            this.playedCards[playerNo] = new BgaCards.LineStock(this.cardManager, document.getElementById(`player-${playerNo}-played-card`));
            this.playedCards[playerNo].addCards(gamedatas.playedCards.filter(card => card.locationArg === playerNo));

        });
        // Display the player hand
        if (!this.bga.players.isCurrentPlayerSpectator()) {
            document.getElementById('player-tables').insertAdjacentHTML('afterend', `
                <div class="player-hand whiteblock">
                    <strong>${_('Your hand')}</strong>
                    <div id="myhand"></div>
                </div>
            `);
            this.playerHand = new BgaCards.HandStock(this.cardManager, document.getElementById('myhand'));
            this.playerHand.addCards(gamedatas.hand);
            this.playerHand.onCardClick = card => this.bga.states.getCurrentMainStateClass().onPlayCard?.(card);
            this.playerHand.onSelectionChange = selectedCards => this.bga.states.getCurrentMainStateClass().onCardSelectionChange?.(selectedCards);
        }

        // TODO: Set up your game interface here, according to "gamedatas"
        

        // Setup game notifications to handle (see "setupNotifications" method below)
        this.setupNotifications();

        console.log( "Ending game setup" );
    }

    ///////////////////////////////////////////////////
    //// Utility methods

    /*
    
        Here, you can defines some utility methods that you can use everywhere in your javascript
        script. Typically, functions that are used in multiple state classes or outside a state class.
    
    */

    
    ///////////////////////////////////////////////////
    //// Reaction to cometD notifications

    /*
        setupNotifications:
        
        In this method, you associate each of your game notifications with your local method to handle it.
        
        Note: game notification names correspond to "bga->notify->all" calls in your Game.php file.
    
    */
    setupNotifications() {
        console.log( 'notifications subscriptions setup' );
        
        // automatically listen to the notifications, based on the `notif_xxx` function on this class. 
        // Uncomment the logger param to see debug information in the console about notifications.
        this.bga.notifications.setupPromiseNotifications({
            logger: console.log
        });
    }
    /**
     * Place the played card on the player zone.
     *
     * @param {Object} args Notification data sent by the playedDisc notification.
     * @param {number} args.playerNo Player who played the card.
     * @param {Card} args.card the played card.
     * @returns {Promise<void>}
     */
    async notif_playedCard(args)
    {
        await this.playedCards[args.playerNo].addCard(args.card);
    }
    /**
     * Remove the played cards
     *
     * @param {Object} args Notification data sent by the endTrick notification.
     * @param {number} args.playerNo Player who played the card.
     * @returns {Promise<void>}
     */
    async notif_endTrick(args) {
        const winnerZone = document.getElementById(`player-${args.playerNo}-zone`);

        winnerZone.classList.add('trick-winner');

        await this.bga.gameui.wait(1000);

        const trickCards = [];
        this.playedCards.forEach(playedCardStock => trickCards.push(...playedCardStock.getCards()));
        await this.voids[args.playerNo].addCards(trickCards, { fromPlaceholder: 'off', toPlaceholder: 'off', });
        winnerZone.classList.remove('trick-winner');
    }
    /**
     * Set the new hand.
     *
     * @param {Object} args Notification data sent by the dealtCards notification.
     * @param {Card[]} args.hand the new hand.
     * @returns {Promise<void>}
     *//**
     * Set the new hand.
     *
     * @param {Object} args Notification data sent by the dealtCards notification.
     * @param {Card[]} args.hand the new hand.
     * @returns {Promise<void>}
     */
    async notif_dealtCards(args) {
        if (args.hand) {
            await this.playerHand.addCards(args.hand);
        }
    }
    async notif_giveCards(args) {
        await this.playerHand.removeCards(args.cards);
    }
}
