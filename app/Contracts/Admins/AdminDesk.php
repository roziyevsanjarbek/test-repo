<?php

namespace App\Contracts\Admins;

/**
 * The admins who answer support chats live in IziDriver (decision 2026-12-04:
 * IziDriver's admins answer carrier support too). IziCarrier asks it who
 * they are and has it tell them about a chat message.
 */
interface AdminDesk
{
    /** A1: ids of the admins who answer support (roles admin / super_admin). @return list<int> */
    public function staffIds(): array;

    /** A2: tells one admin about a chat message outside the panel (Telegram); never throws. */
    public function chatMessage(int $adminId, string $text): void;
}
