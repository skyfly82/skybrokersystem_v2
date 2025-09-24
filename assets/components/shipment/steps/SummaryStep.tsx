import React, { useState } from 'react';
import { motion } from 'framer-motion';
import {
  CheckIcon,
  CreditCardIcon,
  TruckIcon,
  MapPinIcon,
  PackageIcon,
  ShieldCheckIcon,
  ClockIcon,
  ExclamationTriangleIcon
} from '@heroicons/react/24/outline';

interface Address {
  street: string;
  city: string;
  postalCode: string;
  country: string;
  contactName: string;
  contactPhone: string;
  contactEmail?: string;
}

interface CarrierOption {
  code: string;
  name: string;
  price: number;
  estimatedDelivery: string;
  serviceType: string;
}

interface ShipmentData {
  packageType: string;
  weight: number;
  dimensions: {
    length: number;
    width: number;
    height: number;
  };
  senderAddress: Address;
  receiverAddress: Address;
  additionalServices: string[];
  selectedCarrier?: CarrierOption;
}

interface SummaryStepProps {
  data: ShipmentData;
  onSubmit: () => void;
}

const serviceNames: Record<string, string> = {
  insurance: 'Ubezpieczenie przesyłki',
  cod: 'Pobranie gotówkowe',
  priority: 'Przesyłka priorytetowa',
  saturday_delivery: 'Dostawa w sobotę',
  sms_notifications: 'Powiadomienia SMS'
};

const servicePrices: Record<string, number> = {
  insurance: 2.50,
  cod: 3.00,
  priority: 5.00,
  saturday_delivery: 4.00,
  sms_notifications: 1.00
};

const SummaryStep: React.FC<SummaryStepProps> = ({ data, onSubmit }) => {
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [acceptTerms, setAcceptTerms] = useState(false);

  const calculateServicesTotal = () => {
    return data.additionalServices.reduce((total, serviceId) => {
      return total + (servicePrices[serviceId] || 0);
    }, 0);
  };

  const calculateTotalPrice = () => {
    const basePrice = data.selectedCarrier?.price || 0;
    const servicesPrice = calculateServicesTotal();
    return basePrice + servicesPrice;
  };

  const handleSubmit = async () => {
    if (!acceptTerms) {
      alert('Musisz zaakceptować regulamin, aby kontynuować.');
      return;
    }

    setIsSubmitting(true);
    try {
      await onSubmit();
    } catch (error) {
      console.error('Submit failed:', error);
    } finally {
      setIsSubmitting(false);
    }
  };

  const formatAddress = (address: Address) => {
    return `${address.street}, ${address.postalCode} ${address.city}, ${address.country}`;
  };

  const isDataComplete = () => {
    return !!(
      data.packageType &&
      data.weight &&
      data.dimensions &&
      data.senderAddress?.contactName &&
      data.receiverAddress?.contactName &&
      data.selectedCarrier
    );
  };

  return (
    <div className="space-y-6">
      {/* Validation Warning */}
      {!isDataComplete() && (
        <div className="bg-amber-50 border border-amber-200 rounded-lg p-4">
          <div className="flex items-center">
            <ExclamationTriangleIcon className="w-5 h-5 text-amber-600 mr-2" />
            <div>
              <h4 className="text-amber-800 font-medium">Uzupełnij dane przesyłki</h4>
              <p className="text-amber-700 text-sm mt-1">
                Niektóre wymagane informacje są niepełne. Wróć do poprzednich kroków, aby je uzupełnić.
              </p>
            </div>
          </div>
        </div>
      )}

      {/* Package Summary */}
      <motion.div
        initial={{ opacity: 0, y: 20 }}
        animate={{ opacity: 1, y: 0 }}
        className="bg-white border border-gray-200 rounded-xl p-6"
      >
        <div className="flex items-center mb-4">
          <PackageIcon className="w-6 h-6 text-blue-600 mr-2" />
          <h3 className="text-lg font-semibold text-gray-900">Szczegóły przesyłki</h3>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
          <div>
            <span className="text-gray-500">Typ:</span>
            <div className="font-medium text-gray-900 capitalize">
              {data.packageType?.replace('_', ' ')}
            </div>
          </div>
          <div>
            <span className="text-gray-500">Waga:</span>
            <div className="font-medium text-gray-900">{data.weight} kg</div>
          </div>
          <div>
            <span className="text-gray-500">Wymiary:</span>
            <div className="font-medium text-gray-900">
              {data.dimensions?.length} × {data.dimensions?.width} × {data.dimensions?.height} cm
            </div>
          </div>
        </div>
      </motion.div>

      {/* Addresses */}
      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        {/* Sender */}
        <motion.div
          initial={{ opacity: 0, x: -20 }}
          animate={{ opacity: 1, x: 0 }}
          className="bg-white border border-gray-200 rounded-xl p-6"
        >
          <div className="flex items-center mb-4">
            <MapPinIcon className="w-5 h-5 text-green-600 mr-2" />
            <h4 className="font-semibold text-gray-900">Nadawca</h4>
          </div>

          {data.senderAddress ? (
            <div className="space-y-2 text-sm">
              <div className="font-medium text-gray-900">
                {data.senderAddress.contactName}
              </div>
              <div className="text-gray-700">
                {formatAddress(data.senderAddress)}
              </div>
              <div className="text-gray-600">
                Tel: {data.senderAddress.contactPhone}
              </div>
              {data.senderAddress.contactEmail && (
                <div className="text-gray-600">
                  Email: {data.senderAddress.contactEmail}
                </div>
              )}
            </div>
          ) : (
            <div className="text-gray-500 text-sm">Brak danych nadawcy</div>
          )}
        </motion.div>

        {/* Receiver */}
        <motion.div
          initial={{ opacity: 0, x: 20 }}
          animate={{ opacity: 1, x: 0 }}
          className="bg-white border border-gray-200 rounded-xl p-6"
        >
          <div className="flex items-center mb-4">
            <MapPinIcon className="w-5 h-5 text-blue-600 mr-2" />
            <h4 className="font-semibold text-gray-900">Odbiorca</h4>
          </div>

          {data.receiverAddress ? (
            <div className="space-y-2 text-sm">
              <div className="font-medium text-gray-900">
                {data.receiverAddress.contactName}
              </div>
              <div className="text-gray-700">
                {formatAddress(data.receiverAddress)}
              </div>
              <div className="text-gray-600">
                Tel: {data.receiverAddress.contactPhone}
              </div>
              {data.receiverAddress.contactEmail && (
                <div className="text-gray-600">
                  Email: {data.receiverAddress.contactEmail}
                </div>
              )}
            </div>
          ) : (
            <div className="text-gray-500 text-sm">Brak danych odbiorcy</div>
          )}
        </motion.div>
      </div>

      {/* Selected Carrier */}
      {data.selectedCarrier && (
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          animate={{ opacity: 1, y: 0 }}
          className="bg-white border border-gray-200 rounded-xl p-6"
        >
          <div className="flex items-center mb-4">
            <TruckIcon className="w-6 h-6 text-purple-600 mr-2" />
            <h3 className="text-lg font-semibold text-gray-900">Wybrany kurier</h3>
          </div>

          <div className="flex items-center justify-between">
            <div>
              <div className="font-medium text-gray-900">{data.selectedCarrier.name}</div>
              <div className="text-sm text-gray-600">
                {data.selectedCarrier.serviceType} • {data.selectedCarrier.estimatedDelivery}
              </div>
            </div>
            <div className="text-right">
              <div className="text-lg font-bold text-purple-600">
                {data.selectedCarrier.price.toFixed(2)} PLN
              </div>
              <div className="text-xs text-gray-500">Cena bazowa</div>
            </div>
          </div>
        </motion.div>
      )}

      {/* Additional Services */}
      {data.additionalServices && data.additionalServices.length > 0 && (
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          animate={{ opacity: 1, y: 0 }}
          className="bg-white border border-gray-200 rounded-xl p-6"
        >
          <div className="flex items-center mb-4">
            <ShieldCheckIcon className="w-6 h-6 text-indigo-600 mr-2" />
            <h3 className="text-lg font-semibold text-gray-900">Dodatkowe usługi</h3>
          </div>

          <div className="space-y-3">
            {data.additionalServices.map((serviceId) => (
              <div key={serviceId} className="flex items-center justify-between">
                <div className="flex items-center">
                  <CheckIcon className="w-4 h-4 text-green-500 mr-2" />
                  <span className="text-gray-900">{serviceNames[serviceId] || serviceId}</span>
                </div>
                <span className="font-medium text-gray-900">
                  +{(servicePrices[serviceId] || 0).toFixed(2)} PLN
                </span>
              </div>
            ))}
          </div>
        </motion.div>
      )}

      {/* Price Summary */}
      <motion.div
        initial={{ opacity: 0, y: 20 }}
        animate={{ opacity: 1, y: 0 }}
        className="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-xl p-6"
      >
        <h3 className="text-lg font-semibold text-gray-900 mb-4">Podsumowanie kosztów</h3>

        <div className="space-y-2">
          {data.selectedCarrier && (
            <div className="flex justify-between text-gray-700">
              <span>Koszt wysyłki ({data.selectedCarrier.name})</span>
              <span>{data.selectedCarrier.price.toFixed(2)} PLN</span>
            </div>
          )}

          {data.additionalServices && data.additionalServices.length > 0 && (
            <div className="flex justify-between text-gray-700">
              <span>Dodatkowe usługi</span>
              <span>{calculateServicesTotal().toFixed(2)} PLN</span>
            </div>
          )}

          <div className="border-t border-blue-200 pt-2 mt-4">
            <div className="flex justify-between text-lg font-bold text-gray-900">
              <span>Całkowity koszt</span>
              <span className="text-blue-600">{calculateTotalPrice().toFixed(2)} PLN</span>
            </div>
          </div>
        </div>
      </motion.div>

      {/* Terms and Conditions */}
      <div className="bg-white border border-gray-200 rounded-xl p-6">
        <label className="flex items-start">
          <input
            type="checkbox"
            checked={acceptTerms}
            onChange={(e) => setAcceptTerms(e.target.checked)}
            className="mt-1 h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
          />
          <span className="ml-3 text-sm text-gray-700">
            Akceptuję{' '}
            <a href="/terms" target="_blank" className="text-blue-600 hover:text-blue-700 underline">
              regulamin usługi
            </a>{' '}
            oraz{' '}
            <a href="/privacy" target="_blank" className="text-blue-600 hover:text-blue-700 underline">
              politykę prywatności
            </a>
            . Wyrażam zgodę na przetwarzanie moich danych osobowych w celu realizacji przesyłki.
          </span>
        </label>
      </div>

      {/* Submit Button */}
      <motion.div
        initial={{ opacity: 0 }}
        animate={{ opacity: 1 }}
        className="flex justify-center pt-4"
      >
        <button
          onClick={handleSubmit}
          disabled={!isDataComplete() || !acceptTerms || isSubmitting}
          className={`
            px-8 py-4 rounded-xl font-semibold text-lg transition-all duration-200 flex items-center
            ${isDataComplete() && acceptTerms && !isSubmitting
              ? 'bg-green-600 hover:bg-green-700 text-white shadow-lg hover:shadow-xl transform hover:-translate-y-1'
              : 'bg-gray-300 text-gray-500 cursor-not-allowed'
            }
          `}
        >
          {isSubmitting ? (
            <>
              <ClockIcon className="w-5 h-5 mr-2 animate-spin" />
              Składanie zamówienia...
            </>
          ) : (
            <>
              <CreditCardIcon className="w-5 h-5 mr-2" />
              Złóż zamówienie • {calculateTotalPrice().toFixed(2)} PLN
            </>
          )}
        </button>
      </motion.div>

      {/* Delivery Time Info */}
      {data.selectedCarrier && (
        <div className="text-center text-sm text-gray-600">
          <ClockIcon className="w-4 h-4 inline mr-1" />
          Przewidywany czas dostawy: {data.selectedCarrier.estimatedDelivery}
        </div>
      )}
    </div>
  );
};

export default SummaryStep;