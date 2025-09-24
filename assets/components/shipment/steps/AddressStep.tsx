import React, { useState, useEffect } from 'react';
import { motion } from 'framer-motion';
import { MagnifyingGlassIcon, BookmarkIcon, PlusIcon } from '@heroicons/react/24/outline';

interface Address {
  street: string;
  city: string;
  postalCode: string;
  country: string;
  contactName: string;
  contactPhone: string;
  contactEmail?: string;
}

interface ShipmentData {
  senderAddress: Address;
  receiverAddress: Address;
}

interface AddressStepProps {
  data: ShipmentData;
  onChange: (updates: Partial<ShipmentData>) => void;
  onAddressValidate?: () => void;
}

interface SavedAddress {
  id: number;
  name: string;
  address: Address;
  type: 'sender' | 'receiver' | 'both';
}

const defaultAddress: Address = {
  street: '',
  city: '',
  postalCode: '',
  country: 'PL',
  contactName: '',
  contactPhone: '',
  contactEmail: ''
};

const AddressStep: React.FC<AddressStepProps> = ({ data, onChange, onAddressValidate }) => {
  const [activeTab, setActiveTab] = useState<'sender' | 'receiver'>('sender');
  const [savedAddresses, setSavedAddresses] = useState<SavedAddress[]>([]);
  const [showSuggestions, setShowSuggestions] = useState(false);
  const [addressSuggestions, setAddressSuggestions] = useState<string[]>([]);

  const currentAddress = data[`${activeTab}Address`] || defaultAddress;

  useEffect(() => {
    // Load saved addresses
    loadSavedAddresses();
  }, []);

  useEffect(() => {
    // Validate addresses when they change
    if (onAddressValidate && isAddressComplete(data.senderAddress) && isAddressComplete(data.receiverAddress)) {
      onAddressValidate();
    }
  }, [data.senderAddress, data.receiverAddress, onAddressValidate]);

  const loadSavedAddresses = async () => {
    try {
      const response = await fetch('/customer/shipments/wizard/saved-addresses');
      if (response.ok) {
        const addresses = await response.json();
        setSavedAddresses(addresses);
      }
    } catch (error) {
      console.error('Failed to load saved addresses:', error);
    }
  };

  const isAddressComplete = (address: Address): boolean => {
    return !!(address?.street && address?.city && address?.postalCode &&
              address?.contactName && address?.contactPhone);
  };

  const handleAddressChange = (field: keyof Address, value: string) => {
    const updatedAddress = {
      ...currentAddress,
      [field]: value
    };

    onChange({
      [`${activeTab}Address`]: updatedAddress
    } as Partial<ShipmentData>);

    // Trigger address suggestions for street field
    if (field === 'street' && value.length > 2) {
      searchAddressSuggestions(value);
    }
  };

  const searchAddressSuggestions = async (query: string) => {
    try {
      const response = await fetch('/customer/shipments/wizard/address/suggest', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ query, country: currentAddress.country })
      });

      if (response.ok) {
        const result = await response.json();
        setAddressSuggestions(result.suggestions || []);
        setShowSuggestions(true);
      }
    } catch (error) {
      console.error('Failed to get address suggestions:', error);
    }
  };

  const selectSavedAddress = (savedAddress: SavedAddress) => {
    onChange({
      [`${activeTab}Address`]: savedAddress.address
    } as Partial<ShipmentData>);
  };

  const saveCurrentAddress = async () => {
    if (!isAddressComplete(currentAddress)) {
      alert('Please complete all required fields before saving');
      return;
    }

    try {
      const response = await fetch('/customer/shipments/wizard/save-address', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          ...currentAddress,
          type: activeTab,
          name: `${currentAddress.contactName} - ${currentAddress.city}`
        })
      });

      if (response.ok) {
        alert('Address saved successfully');
        loadSavedAddresses();
      }
    } catch (error) {
      console.error('Failed to save address:', error);
    }
  };

  const swapAddresses = () => {
    const temp = data.senderAddress;
    onChange({
      senderAddress: data.receiverAddress,
      receiverAddress: temp
    });
  };

  const renderAddressForm = () => (
    <div className="space-y-4">
      {/* Contact Information */}
      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
          <label className="block text-sm font-medium text-gray-700 mb-2">
            Imię i nazwisko *
          </label>
          <input
            type="text"
            value={currentAddress.contactName}
            onChange={(e) => handleAddressChange('contactName', e.target.value)}
            className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
            placeholder="Jan Kowalski"
          />
        </div>
        <div>
          <label className="block text-sm font-medium text-gray-700 mb-2">
            Telefon *
          </label>
          <input
            type="tel"
            value={currentAddress.contactPhone}
            onChange={(e) => handleAddressChange('contactPhone', e.target.value)}
            className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
            placeholder="+48 123 456 789"
          />
        </div>
      </div>

      <div>
        <label className="block text-sm font-medium text-gray-700 mb-2">
          E-mail
        </label>
        <input
          type="email"
          value={currentAddress.contactEmail || ''}
          onChange={(e) => handleAddressChange('contactEmail', e.target.value)}
          className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
          placeholder="jan.kowalski@example.com"
        />
      </div>

      {/* Address Information */}
      <div className="relative">
        <label className="block text-sm font-medium text-gray-700 mb-2">
          Ulica i numer *
        </label>
        <div className="relative">
          <input
            type="text"
            value={currentAddress.street}
            onChange={(e) => handleAddressChange('street', e.target.value)}
            className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
            placeholder="ul. Przykładowa 123"
          />
          <MagnifyingGlassIcon className="absolute right-3 top-2.5 h-5 w-5 text-gray-400" />
        </div>

        {/* Address Suggestions */}
        {showSuggestions && addressSuggestions.length > 0 && (
          <div className="absolute z-10 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-48 overflow-y-auto">
            {addressSuggestions.map((suggestion, index) => (
              <button
                key={index}
                onClick={() => {
                  handleAddressChange('street', suggestion);
                  setShowSuggestions(false);
                }}
                className="w-full text-left px-3 py-2 hover:bg-gray-100 first:rounded-t-lg last:rounded-b-lg"
              >
                {suggestion}
              </button>
            ))}
          </div>
        )}
      </div>

      <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
          <label className="block text-sm font-medium text-gray-700 mb-2">
            Kod pocztowy *
          </label>
          <input
            type="text"
            value={currentAddress.postalCode}
            onChange={(e) => handleAddressChange('postalCode', e.target.value)}
            className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
            placeholder="00-000"
            pattern="\d{2}-\d{3}"
          />
        </div>
        <div>
          <label className="block text-sm font-medium text-gray-700 mb-2">
            Miasto *
          </label>
          <input
            type="text"
            value={currentAddress.city}
            onChange={(e) => handleAddressChange('city', e.target.value)}
            className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
            placeholder="Warszawa"
          />
        </div>
        <div>
          <label className="block text-sm font-medium text-gray-700 mb-2">
            Kraj *
          </label>
          <select
            value={currentAddress.country}
            onChange={(e) => handleAddressChange('country', e.target.value)}
            className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
          >
            <option value="PL">Polska</option>
            <option value="DE">Niemcy</option>
            <option value="CZ">Czechy</option>
            <option value="SK">Słowacja</option>
            <option value="UA">Ukraina</option>
          </select>
        </div>
      </div>

      {/* Save Address Button */}
      <div className="pt-4">
        <button
          onClick={saveCurrentAddress}
          disabled={!isAddressComplete(currentAddress)}
          className="flex items-center px-4 py-2 text-sm text-blue-600 hover:text-blue-700 disabled:text-gray-400 disabled:cursor-not-allowed"
        >
          <PlusIcon className="w-4 h-4 mr-2" />
          Zapisz adres do książki adresowej
        </button>
      </div>
    </div>
  );

  return (
    <div className="space-y-6">
      {/* Tab Navigation */}
      <div className="flex items-center justify-between">
        <div className="flex space-x-1 bg-gray-100 rounded-lg p-1">
          <button
            onClick={() => setActiveTab('sender')}
            className={`px-4 py-2 rounded-md text-sm font-medium transition-colors ${
              activeTab === 'sender'
                ? 'bg-white text-blue-600 shadow-sm'
                : 'text-gray-500 hover:text-gray-700'
            }`}
          >
            Nadawca
          </button>
          <button
            onClick={() => setActiveTab('receiver')}
            className={`px-4 py-2 rounded-md text-sm font-medium transition-colors ${
              activeTab === 'receiver'
                ? 'bg-white text-blue-600 shadow-sm'
                : 'text-gray-500 hover:text-gray-700'
            }`}
          >
            Odbiorca
          </button>
        </div>

        {/* Swap Addresses */}
        <button
          onClick={swapAddresses}
          className="px-3 py-2 text-sm text-gray-600 hover:text-gray-800 border border-gray-300 rounded-lg hover:bg-gray-50"
        >
          ⇄ Zamień adresy
        </button>
      </div>

      {/* Saved Addresses */}
      {savedAddresses.length > 0 && (
        <div className="bg-gray-50 rounded-lg p-4">
          <div className="flex items-center mb-3">
            <BookmarkIcon className="w-5 h-5 text-gray-500 mr-2" />
            <h4 className="text-sm font-medium text-gray-700">Zapisane adresy</h4>
          </div>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-2">
            {savedAddresses
              .filter(addr => addr.type === activeTab || addr.type === 'both')
              .map((savedAddress) => (
                <button
                  key={savedAddress.id}
                  onClick={() => selectSavedAddress(savedAddress)}
                  className="text-left p-3 bg-white border border-gray-200 rounded-lg hover:border-blue-300 hover:bg-blue-50 transition-colors"
                >
                  <div className="font-medium text-sm text-gray-900">{savedAddress.name}</div>
                  <div className="text-xs text-gray-500 mt-1">
                    {savedAddress.address.street}, {savedAddress.address.city}
                  </div>
                </button>
              ))}
          </div>
        </div>
      )}

      {/* Address Form */}
      <motion.div
        key={activeTab}
        initial={{ opacity: 0, x: 20 }}
        animate={{ opacity: 1, x: 0 }}
        transition={{ duration: 0.3 }}
        className="bg-white border border-gray-200 rounded-xl p-6"
      >
        <h3 className="text-lg font-semibold text-gray-900 mb-4">
          Dane {activeTab === 'sender' ? 'nadawcy' : 'odbiorcy'}
        </h3>
        {renderAddressForm()}
      </motion.div>

      {/* Address Validation Status */}
      <div className="flex items-center justify-center space-x-8 text-sm">
        <div className={`flex items-center ${
          isAddressComplete(data.senderAddress) ? 'text-green-600' : 'text-gray-400'
        }`}>
          <div className={`w-2 h-2 rounded-full mr-2 ${
            isAddressComplete(data.senderAddress) ? 'bg-green-500' : 'bg-gray-300'
          }`} />
          Adres nadawcy
        </div>
        <div className={`flex items-center ${
          isAddressComplete(data.receiverAddress) ? 'text-green-600' : 'text-gray-400'
        }`}>
          <div className={`w-2 h-2 rounded-full mr-2 ${
            isAddressComplete(data.receiverAddress) ? 'bg-green-500' : 'bg-gray-300'
          }`} />
          Adres odbiorcy
        </div>
      </div>
    </div>
  );
};

export default AddressStep;