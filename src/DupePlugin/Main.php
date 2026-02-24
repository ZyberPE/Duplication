<?php

namespace DupePlugin;

use pocketmine\plugin\PluginBase;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\player\Player;
use pocketmine\item\Item;
use pocketmine\block\Chest;
use pocketmine\block\TrappedChest;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;

class Main extends PluginBase implements Listener {

    /** @var array<string, Item[]> */
    private array $pendingDupes = [];

    public function onEnable(): void {
        $this->getLogger()->info("DupePlugin v1.2 enabled!");
        $this->getServer()->getPluginManager()->registerEvents($this, $this);
    }

    public function onDisable(): void {
        $this->getLogger()->info("DupePlugin disabled!");
    }

    public function onCommand(CommandSender $sender, Command $command, string $label, array $args): bool {
        if(!$sender instanceof Player) return false;

        if(strtolower($command->getName()) === "dupe") {
            if(!$sender->hasPermission("dupe.allowed")) {
                $sender->sendMessage("§cYou do not have permission to use this command.");
                return true;
            }

            $inventoryItems = $sender->getInventory()->getContents();

            if(empty($inventoryItems)) {
                $sender->sendMessage("§cYour inventory is empty!");
                return true;
            }

            // Save inventory items for this player
            $this->pendingDupes[$sender->getName()] = $inventoryItems;

            $sender->sendMessage("§aClick a chest to duplicate your inventory into it!");
            return true;
        }

        return false;
    }

    public function onPlayerInteract(PlayerInteractEvent $event): void {
        $player = $event->getPlayer();
        $block = $event->getBlock();

        if(!isset($this->pendingDupes[$player->getName()])) return;

        // Use instanceof instead of getId()
        if($block instanceof Chest || $block instanceof TrappedChest) {

            $tile = $block->getPosition()->getWorld()->getTile($block->getPosition());

            if($tile instanceof \pocketmine\block\tile\Chest) {
                $chestInventory = $tile->getInventory();

                // Handles double chests automatically
                foreach($this->pendingDupes[$player->getName()] as $item) {
                    $chestInventory->addItem($item->copy());
                }

                $player->sendMessage("§aYour inventory has been duplicated into this chest!");
                unset($this->pendingDupes[$player->getName()]);

                $event->cancel(); // Prevent normal chest opening
            } else {
                $player->sendMessage("§cThis is not a valid chest.");
            }
        }
    }
}
