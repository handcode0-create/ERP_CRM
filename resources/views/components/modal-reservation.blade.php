<div>
    @if($isOpen)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F172A]/40 backdrop-blur-xs p-4" x-data x-cloak>
        <!-- Overlay cliquable pour fermer -->
        <div class="absolute inset-0" wire:click="closeModal"></div>
        
        <div class="relative bg-[#FFFFFF] w-full max-w-2xl rounded-3xl shadow-2xl border border-[#E2E8F0] overflow-hidden transform transition-all">
            
            <div class="bg-[#0F172A] text-white p-6 flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-bold">Nouvelle Réservation</h3>
                    <p class="text-xs text-slate-300 font-medium mt-0.5">Enregistrement sécurisé dans le système</p>
                </div>
                <button wire:click="closeModal" class="text-slate-400 hover:text-white p-2 rounded-full transition">
                    ✕
                </button>
            </div>

            <form wire:submit.prevent="saveReservation">
                <div class="p-6 space-y-4">
                    
                    @if ($errors->any())
                        <div class="bg-red-50 text-red-600 p-4 rounded-2xl text-sm border border-red-200">
                            <ul class="list-disc pl-4 space-y-1 font-medium">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-[#64748B] mb-2">Chambre</label>
                            <select wire:model="room_id" class="w-full bg-[#F5F6FA] border border-[#CBD5E1] rounded-xl px-3 py-2.5 text-sm text-[#1E293B] font-semibold focus:outline-none focus:border-[#C59B27] focus:ring-1 focus:ring-[#C59B27]" required>
                                <option value="">Sélectionner une chambre</option>
                                @foreach($roomsList as $room)
                                    <option value="{{ $room->id }}">Chambre #{{ $room->room_number }} ({{ $room->roomType->name ?? 'Standard' }})</option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-[#64748B] mb-2">Client</label>
                            <select wire:model="guest_id" class="w-full bg-[#F5F6FA] border border-[#CBD5E1] rounded-xl px-3 py-2.5 text-sm text-[#1E293B] font-semibold focus:outline-none focus:border-[#C59B27] focus:ring-1 focus:ring-[#C59B27]" required>
                                <option value="">Sélectionner un client</option>
                                @foreach($guestsList as $guest)
                                    <option value="{{ $guest->id }}">{{ $guest->first_name }} {{ $guest->last_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-[#F5F6FA]/50 p-4 rounded-2xl border border-[#E2E8F0]">
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-[#64748B] mb-2">Date d'arrivée</label>
                            <input type="date" wire:model.live="check_in_date" class="w-full bg-[#FFFFFF] border border-[#CBD5E1] rounded-xl px-3 py-2.5 text-sm text-[#1E293B] font-bold focus:outline-none focus:border-[#C59B27]" required>
                        </div>

                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-[#64748B] mb-2">Date de départ</label>
                            <input type="date" wire:model="check_out_date" class="w-full bg-[#FFFFFF] border border-[#CBD5E1] rounded-xl px-3 py-2.5 text-sm text-[#1E293B] font-bold focus:outline-none focus:border-[#C59B27]" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-[#64748B] mb-2">Montant Total (FCFA)</label>
                            <input type="number" wire:model="total_amount" placeholder="Ex: 35000" class="w-full bg-[#F5F6FA] border border-[#CBD5E1] rounded-xl px-3 py-2.5 text-sm text-[#1E293B] font-bold focus:outline-none focus:border-[#C59B27]" required>
                        </div>

                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-[#64748B] mb-2">Acompte versé (FCFA)</label>
                            <input type="number" wire:model="deposit_amount" placeholder="Ex: 10000" class="w-full bg-[#F5F6FA] border border-[#CBD5E1] rounded-xl px-3 py-2.5 text-sm text-[#1E293B] font-bold focus:outline-none focus:border-[#C59B27]">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-[#64748B] mb-2">Notes & Demandes spéciales</label>
                        <textarea wire:model="notes" rows="2" class="w-full bg-[#F5F6FA] border border-[#CBD5E1] rounded-xl px-3 py-2.5 text-sm text-[#1E293B] focus:outline-none focus:border-[#C59B27]"></textarea>
                    </div>
                </div>
                
                <div class="bg-[#F5F6FA] px-6 py-4 border-t border-[#E2E8F0] flex justify-end gap-3 rounded-b-3xl">
                    <button type="button" wire:click="closeModal" class="px-5 py-2.5 bg-[#FFFFFF] border border-[#CBD5E1] text-[#1E293B] font-bold text-xs rounded-xl hover:bg-[#F2F1EC] transition">
                        Annuler
                    </button>
                    <button type="submit" class="px-5 py-2.5 bg-[#C59B27] text-white font-bold text-xs rounded-xl hover:bg-[#A8821F] transition shadow-md flex items-center gap-2">
                        <span>Enregistrer la réservation</span>
                        <svg wire:loading wire:target="saveReservation" class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>