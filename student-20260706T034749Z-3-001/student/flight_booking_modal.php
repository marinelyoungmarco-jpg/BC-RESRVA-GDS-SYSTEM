<!-- Booking Modal/Form -->
<div id="bookingModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b border-gray-200">
            <div class="flex justify-between items-center">
                <h2 class="text-2xl font-bold text-gray-800">Complete Your Booking</h2>
                <button onclick="closeBookingModal()" class="text-gray-500 hover:text-gray-700 text-2xl">&times;</button>
            </div>
        </div>
        <form method="POST" action="book.php" class="p-6" autocomplete="off">
            <input type="hidden" name="action" value="create_booking">
            <input type="hidden" name="flight_id" id="booking_flight_id" value="">
            <input type="hidden" name="return_flight_id" id="booking_return_flight_id" value="">
            <input type="hidden" name="hotel_id" id="booking_hotel_id" value="">
            <input type="hidden" name="car_id" id="booking_car_id" value="">
            <input type="hidden" name="passenger_type" id="booking_passenger_type" value="<?php echo htmlspecialchars($selected_passenger_type ?? 'Adult'); ?>">
            <input type="hidden" name="travel_class" id="booking_travel_class" value="<?php echo htmlspecialchars($selected_travel_class ?? 'Economy'); ?>">
            
            <!-- Selected Services Summary -->
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Selected Services</h3>
                <div id="selectedServices" class="space-y-3">
                    <!-- Selected items will be displayed here -->
                </div>
                
                <!-- Passenger Information -->
                <div class="mt-4 p-4 bg-gray-50 rounded-lg">
                    <p class="text-sm font-semibold text-gray-700 mb-2">Passenger Details</p>
                    <p class="text-sm text-gray-600" id="booking_passenger_info">-</p>
                </div>
            </div>

            <!-- Booking Type -->
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Booking Type *</label>
                <select name="booking_type" id="booking_type" required 
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="">Select Booking Type</option>
                    <option value="flight">Flight Only</option>
                    <option value="package">Package (Round Trip)</option>
                </select>
            </div>

            <!-- Booking Date -->
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">Booking Date *</label>
                <input type="datetime-local" name="booking_date" required 
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                       value="<?php echo date('Y-m-d\TH:i'); ?>">
                <p class="text-xs text-gray-500 mt-1">Select the date and time for this booking</p>
            </div>

            <!-- Submit Button -->
            <div class="flex justify-end space-x-4">
                <button type="button" onclick="closeBookingModal()" 
                        class="px-6 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" 
                        class="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-md font-medium">
                    Confirm Booking
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function updateBookingModal() {
    const modal = document.getElementById('bookingModal');
    const servicesDiv = document.getElementById('selectedServices');
    const flightInput = document.getElementById('booking_flight_id');
    const returnFlightInput = document.getElementById('booking_return_flight_id');
    const typeSelect = document.getElementById('booking_type');
    const passengerType = document.getElementById('booking_passenger_type');
    const travelClass = document.getElementById('booking_travel_class');
    const passengerInfo = document.getElementById('booking_passenger_info');

    servicesDiv.innerHTML = '';
    
    flightInput.value = selectedItems.flight ? selectedItems.flight.id : '';
    returnFlightInput.value = selectedItems.returnFlight ? selectedItems.returnFlight.id : '';
    
    if (passengerType && travelClass && passengerInfo) {
        passengerType.value = passengerData.passengerType;
        travelClass.value = passengerData.travelClass;
        
        const infoText = `1 ${passengerData.passengerType} • ${passengerData.travelClass}`;
        passengerInfo.textContent = infoText;
    }
    
    if (selectedItems.flight) {
        const flightDiv = document.createElement('div');
        flightDiv.className = 'bg-blue-50 p-4 rounded-lg mb-3';
        flightDiv.innerHTML = `
            <div class="flex justify-between items-center">
                <div>
                    <p class="font-semibold text-blue-900">✈️ Outbound Flight</p>
                    <p class="text-sm text-blue-700">${selectedItems.flight.airline}</p>
                    <p class="text-sm text-blue-700">${selectedItems.flight.origin} → ${selectedItems.flight.destination}</p>
                    <p class="text-xs text-blue-600 mt-1">${selectedItems.flight.departureDate || ''}</p>
                </div>
                <button type="button" onclick="removeFlight()" class="text-red-600 hover:text-red-800">Remove</button>
            </div>
        `;
        servicesDiv.appendChild(flightDiv);
    }
    
    if (selectedItems.returnFlight) {
        const returnFlightDiv = document.createElement('div');
        returnFlightDiv.className = 'bg-green-50 p-4 rounded-lg mb-3';
        returnFlightDiv.innerHTML = `
            <div class="flex justify-between items-center">
                <div>
                    <p class="font-semibold text-green-900">✈️ Return Flight</p>
                    <p class="text-sm text-green-700">${selectedItems.returnFlight.airline}</p>
                    <p class="text-sm text-green-700">${selectedItems.returnFlight.origin} → ${selectedItems.returnFlight.destination}</p>
                    <p class="text-xs text-green-600 mt-1">${selectedItems.returnFlight.departureDate || ''}</p>
                </div>
                <button type="button" onclick="removeReturnFlight()" class="text-red-600 hover:text-red-800">Remove</button>
            </div>
        `;
        servicesDiv.appendChild(returnFlightDiv);
    }
    
    if (selectedItems.flight && selectedItems.returnFlight) {
        typeSelect.value = 'package';
    } else if (selectedItems.flight) {
        typeSelect.value = 'flight';
    }
    
    if (selectedItems.flight || selectedItems.returnFlight) {
        modal.classList.remove('hidden');
    }
}

function removeFlight() {
    selectedItems.flight = null;
    updateBookingModal();
}

function removeReturnFlight() {
    selectedItems.returnFlight = null;
    updateBookingModal();
}

function closeBookingModal() {
    const modal = document.getElementById('bookingModal');
    modal.classList.add('hidden');
}

document.getElementById('bookingModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeBookingModal();
    }
});
</script>

