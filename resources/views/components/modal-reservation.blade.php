<div id="modal-reservation" class="modal-backdrop hidden">
    <div class="modal-content animate-slide-up">
        <div class="flex items-center justify-between pb-4 border-b border-border-subtle">
            <h3 class="text-lg font-bold text-content-primary">Nouvelle Réservation</h3>
            <button onclick="closeReservationModal()" class="text-content-tertiary hover:text-content-primary">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form action="#" method="POST" class="mt-4 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-medium text-content-secondary mb-1">Nom du client</label>
                <input type="text" name="client_name" class="input-field" placeholder="ex: Jean Konan" required>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-content-secondary mb-1">Chambre</label>
                    <select name="room_id" class="input-field">
                        <option value="101">Suite 101</option>
                        <option value="102">Standard 102</option>
                        <option value="103">Deluxe 103</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-content-secondary mb-1">Tarif (FCFA)</label>
                    <input type="number" name="price" class="input-field" placeholder="35 000" required>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-content-secondary mb-1">Date d'arrivée</label>
                    <input type="date" name="check_in" class="input-field" required>
                </div>
                <div>
                    <label class="block text-xs font-medium text-content-secondary mb-1">Date de départ</label>
                    <input type="date" name="check_out" class="input-field" required>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-border-subtle">
                <button type="button" onclick="closeReservationModal()" class="btn btn-secondary">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer la réservation</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openReservationModal() {
        document.getElementById('modal-reservation').classList.remove('hidden');
    }
    function closeReservationModal() {
        document.getElementById('modal-reservation').classList.add('hidden');
    }
</script>