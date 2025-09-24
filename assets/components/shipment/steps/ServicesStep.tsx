import React, { useState, useEffect } from 'react';
import { motion } from 'framer-motion';
import {
  ShieldCheckIcon,
  CreditCardIcon,
  ClockIcon,
  CalendarDaysIcon,
  DevicePhoneMobileIcon,
  InformationCircleIcon
} from '@heroicons/react/24/outline';
import { LoadingSpinner } from '../../ui/LoadingSpinner';

interface CarrierOption {
  code: string;
  name: string;
  price: number;
  estimatedDelivery: string;
  serviceType: string;
}

interface ShipmentData {
  additionalServices: string[];
  selectedCarrier?: CarrierOption;
}

interface ServicesStepProps {
  data: ShipmentData;
  carrierOptions: CarrierOption[];
  onChange: (updates: Partial<ShipmentData>) => void;
  isCalculating: boolean;
  pricingError?: string | null;
}

interface AdditionalService {
  id: string;
  name: string;
  description: string;
  icon: React.ComponentType<{ className?: string }>;
  price: number;
  currency: string;
  available: boolean;
  required?: boolean;
  category: 'protection' | 'delivery' | 'convenience';
}

const availableServices: AdditionalService[] = [
  {
    id: 'insurance',
    name: 'Ubezpieczenie przesyłki',
    description: 'Ochrona finansowa na wypadek uszkodzenia lub utraty',
    icon: ShieldCheckIcon,
    price: 2.50,
    currency: 'PLN',
    available: true,
    category: 'protection'
  },
  {
    id: 'cod',
    name: 'Pobranie gotówkowe',
    description: 'Odbiorca płaci za przesyłkę przy dostawie',
    icon: CreditCardIcon,
    price: 3.00,
    currency: 'PLN',
    available: true,
    category: 'convenience'
  },
  {
    id: 'priority',
    name: 'Przesyłka priorytetowa',
    description: 'Szybsze przetwarzanie i dostawa',
    icon: ClockIcon,
    price: 5.00,
    currency: 'PLN',
    available: true,
    category: 'delivery'
  },
  {
    id: 'saturday_delivery',
    name: 'Dostawa w sobotę',
    description: 'Możliwość dostawy w sobotę',
    icon: CalendarDaysIcon,
    price: 4.00,
    currency: 'PLN',
    available: true,
    category: 'delivery'
  },
  {
    id: 'sms_notifications',
    name: 'Powiadomienia SMS',
    description: 'Aktywne informowanie o statusie przesyłki',
    icon: DevicePhoneMobileIcon,
    price: 1.00,
    currency: 'PLN',
    available: true,
    category: 'convenience'
  }
];

const ServicesStep: React.FC<ServicesStepProps> = ({
  data,
  carrierOptions,
  onChange,
  isCalculating,
  pricingError
}) => {
  const [selectedServices, setSelectedServices] = useState<string[]>(data.additionalServices || []);
  const [insuranceAmount, setInsuranceAmount] = useState<number>(100);
  const [codAmount, setCodAmount] = useState<number>(0);

  useEffect(() => {
    onChange({ additionalServices: selectedServices });
  }, [selectedServices, onChange]);

  const toggleService = (serviceId: string) => {
    const newServices = selectedServices.includes(serviceId)
      ? selectedServices.filter(id => id !== serviceId)
      : [...selectedServices, serviceId];

    setSelectedServices(newServices);
  };

  const selectCarrier = (carrier: CarrierOption) => {
    onChange({ selectedCarrier: carrier });
  };

  const calculateTotalServicesCost = () => {
    return selectedServices.reduce((total, serviceId) => {
      const service = availableServices.find(s => s.id === serviceId);
      return total + (service?.price || 0);
    }, 0);
  };

  const renderServiceCard = (service: AdditionalService) => {
    const isSelected = selectedServices.includes(service.id);
    const IconComponent = service.icon;

    return (
      <motion.div
        key={service.id}
        initial={{ opacity: 0, y: 20 }}
        animate={{ opacity: 1, y: 0 }}
        className={`
          border-2 rounded-xl p-4 cursor-pointer transition-all duration-200 hover:shadow-md
          ${isSelected
            ? 'border-blue-500 bg-blue-50'
            : 'border-gray-200 bg-white hover:border-gray-300'
          }
          ${!service.available ? 'opacity-50 cursor-not-allowed' : ''}
        `}
        onClick={() => service.available && toggleService(service.id)}
      >
        <div className="flex items-start">
          <div className={`
            flex-shrink-0 w-10 h-10 rounded-lg flex items-center justify-center
            ${isSelected ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600'}
          `}>
            <IconComponent className="w-6 h-6" />
          </div>

          <div className="ml-3 flex-1">
            <h4 className="font-medium text-gray-900">{service.name}</h4>
            <p className="text-sm text-gray-600 mt-1">{service.description}</p>

            {/* Service-specific inputs */}
            {isSelected && service.id === 'insurance' && (
              <div className="mt-3">
                <label className="block text-xs font-medium text-gray-700 mb-1">
                  Wartość ubezpieczenia (PLN)
                </label>
                <input
                  type="number"
                  min="1"
                  max="10000"
                  value={insuranceAmount}
                  onChange={(e) => setInsuranceAmount(Number(e.target.value))}
                  className="w-full px-2 py-1 text-sm border border-gray-300 rounded focus:ring-1 focus:ring-blue-500"
                  onClick={(e) => e.stopPropagation()}
                />
              </div>
            )}

            {isSelected && service.id === 'cod' && (
              <div className="mt-3">
                <label className="block text-xs font-medium text-gray-700 mb-1">
                  Kwota pobrania (PLN)
                </label>
                <input
                  type="number"
                  min="1"
                  max="5000"
                  value={codAmount}
                  onChange={(e) => setCodAmount(Number(e.target.value))}
                  className="w-full px-2 py-1 text-sm border border-gray-300 rounded focus:ring-1 focus:ring-blue-500"
                  onClick={(e) => e.stopPropagation()}
                />
              </div>
            )}
          </div>

          <div className="text-right ml-3">
            <div className="text-sm font-semibold text-gray-900">
              +{service.price.toFixed(2)} {service.currency}
            </div>
            {!service.available && (
              <div className="text-xs text-red-500 mt-1">Niedostępne</div>
            )}
          </div>
        </div>
      </motion.div>
    );
  };

  const renderCarrierOptions = () => {
    if (isCalculating) {
      return (
        <div className="flex items-center justify-center py-8">
          <LoadingSpinner size="lg" />
          <span className="ml-3 text-gray-600">Porównuję opcje kurierów...</span>
        </div>
      );
    }

    if (pricingError) {
      return (
        <div className="bg-red-50 border border-red-200 rounded-lg p-4">
          <div className="flex items-center">
            <InformationCircleIcon className="w-5 h-5 text-red-600 mr-2" />
            <p className="text-red-700">
              Błąd podczas pobierania opcji kurierskich: {pricingError}
            </p>
          </div>
        </div>
      );
    }

    if (carrierOptions.length === 0) {
      return (
        <div className="bg-gray-50 border border-gray-200 rounded-lg p-6 text-center">
          <p className="text-gray-600">
            Uzupełnij dane przesyłki i adresy, aby wyświetlić dostępne opcje kurierskie
          </p>
        </div>
      );
    }

    return (
      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
        {carrierOptions.map((carrier) => (
          <motion.div
            key={carrier.code}
            initial={{ opacity: 0, scale: 0.95 }}
            animate={{ opacity: 1, scale: 1 }}
            className={`
              border-2 rounded-xl p-4 cursor-pointer transition-all duration-200 hover:shadow-lg
              ${data.selectedCarrier?.code === carrier.code
                ? 'border-green-500 bg-green-50'
                : 'border-gray-200 bg-white hover:border-gray-300'
              }
            `}
            onClick={() => selectCarrier(carrier)}
          >
            <div className="flex items-center justify-between mb-3">
              <h4 className="font-semibold text-gray-900">{carrier.name}</h4>
              <div className="text-right">
                <div className="text-lg font-bold text-green-600">
                  {carrier.price.toFixed(2)} PLN
                </div>
                <div className="text-xs text-gray-500">
                  {carrier.estimatedDelivery}
                </div>
              </div>
            </div>

            <div className="text-sm text-gray-600">
              <div className="flex items-center justify-between">
                <span>Typ usługi:</span>
                <span className="font-medium">{carrier.serviceType}</span>
              </div>
            </div>

            {data.selectedCarrier?.code === carrier.code && (
              <div className="mt-3 pt-3 border-t border-green-200">
                <div className="flex items-center text-green-700 text-sm">
                  <ShieldCheckIcon className="w-4 h-4 mr-1" />
                  Wybrane
                </div>
              </div>
            )}
          </motion.div>
        ))}
      </div>
    );
  };

  const servicesByCategory = {
    protection: availableServices.filter(s => s.category === 'protection'),
    delivery: availableServices.filter(s => s.category === 'delivery'),
    convenience: availableServices.filter(s => s.category === 'convenience')
  };

  return (
    <div className="space-y-8">
      {/* Additional Services */}
      <div>
        <h3 className="text-lg font-semibold text-gray-900 mb-4">
          Dodatkowe usługi
        </h3>

        {/* Protection Services */}
        <div className="mb-6">
          <h4 className="text-md font-medium text-gray-700 mb-3">Ochrona przesyłki</h4>
          <div className="space-y-3">
            {servicesByCategory.protection.map(renderServiceCard)}
          </div>
        </div>

        {/* Delivery Services */}
        <div className="mb-6">
          <h4 className="text-md font-medium text-gray-700 mb-3">Opcje dostawy</h4>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
            {servicesByCategory.delivery.map(renderServiceCard)}
          </div>
        </div>

        {/* Convenience Services */}
        <div className="mb-6">
          <h4 className="text-md font-medium text-gray-700 mb-3">Dodatkowe udogodnienia</h4>
          <div className="space-y-3">
            {servicesByCategory.convenience.map(renderServiceCard)}
          </div>
        </div>

        {/* Services Summary */}
        {selectedServices.length > 0 && (
          <div className="bg-blue-50 border border-blue-200 rounded-lg p-4">
            <h5 className="font-medium text-blue-900 mb-2">Wybrane usługi:</h5>
            <div className="space-y-1">
              {selectedServices.map(serviceId => {
                const service = availableServices.find(s => s.id === serviceId);
                return service ? (
                  <div key={serviceId} className="flex justify-between text-sm text-blue-800">
                    <span>{service.name}</span>
                    <span>+{service.price.toFixed(2)} PLN</span>
                  </div>
                ) : null;
              })}
            </div>
            <div className="border-t border-blue-200 mt-2 pt-2 flex justify-between font-medium text-blue-900">
              <span>Suma dodatkowych usług:</span>
              <span>{calculateTotalServicesCost().toFixed(2)} PLN</span>
            </div>
          </div>
        )}
      </div>

      {/* Carrier Selection */}
      <div>
        <h3 className="text-lg font-semibold text-gray-900 mb-4">
          Wybierz kuriera
        </h3>
        {renderCarrierOptions()}
      </div>
    </div>
  );
};

export default ServicesStep;