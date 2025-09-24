import { useState, useCallback } from 'react';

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

interface ShipmentFormData {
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

const initialFormData: ShipmentFormData = {
  packageType: '',
  weight: 0,
  dimensions: {
    length: 0,
    width: 0,
    height: 0
  },
  senderAddress: {
    street: '',
    city: '',
    postalCode: '',
    country: 'PL',
    contactName: '',
    contactPhone: '',
    contactEmail: ''
  },
  receiverAddress: {
    street: '',
    city: '',
    postalCode: '',
    country: 'PL',
    contactName: '',
    contactPhone: '',
    contactEmail: ''
  },
  additionalServices: [],
  selectedCarrier: undefined
};

export const useShipmentForm = () => {
  const [formData, setFormData] = useState<ShipmentFormData>(initialFormData);

  const updateFormData = useCallback((updates: Partial<ShipmentFormData>) => {
    setFormData(prev => ({ ...prev, ...updates }));
  }, []);

  const validateStep = useCallback(async (stepNumber: number): Promise<boolean> => {
    switch (stepNumber) {
      case 1:
        return validateStep1();
      case 2:
        return validateStep2();
      case 3:
        return validateStep3();
      case 4:
        return validateStep4();
      default:
        return false;
    }
  }, [formData]);

  const validateStep1 = (): boolean => {
    return !!(
      formData.packageType &&
      formData.weight > 0 &&
      formData.dimensions.length > 0 &&
      formData.dimensions.width > 0 &&
      formData.dimensions.height > 0
    );
  };

  const validateStep2 = (): boolean => {
    const validateAddress = (address: Address): boolean => {
      return !!(
        address.contactName &&
        address.contactPhone &&
        address.street &&
        address.city &&
        address.postalCode &&
        address.country
      );
    };

    return validateAddress(formData.senderAddress) && validateAddress(formData.receiverAddress);
  };

  const validateStep3 = (): boolean => {
    // Step 3 is always valid as additional services are optional
    return true;
  };

  const validateStep4 = (): boolean => {
    return !!formData.selectedCarrier;
  };

  const isStepValid = useCallback((stepNumber: number): boolean => {
    switch (stepNumber) {
      case 1:
        return validateStep1();
      case 2:
        return validateStep2();
      case 3:
        return validateStep3();
      case 4:
        return validateStep4();
      default:
        return false;
    }
  }, [formData]);

  const resetForm = useCallback(() => {
    setFormData(initialFormData);
  }, []);

  const getFormErrors = useCallback((stepNumber: number): string[] => {
    const errors: string[] = [];

    switch (stepNumber) {
      case 1:
        if (!formData.packageType) errors.push('Wybierz typ przesyłki');
        if (formData.weight <= 0) errors.push('Podaj wagę przesyłki');
        if (formData.dimensions.length <= 0 || formData.dimensions.width <= 0 || formData.dimensions.height <= 0) {
          errors.push('Podaj wymiary przesyłki');
        }
        break;

      case 2:
        if (!formData.senderAddress.contactName) errors.push('Podaj dane nadawcy');
        if (!formData.senderAddress.street) errors.push('Podaj adres nadawcy');
        if (!formData.receiverAddress.contactName) errors.push('Podaj dane odbiorcy');
        if (!formData.receiverAddress.street) errors.push('Podaj adres odbiorcy');
        break;

      case 4:
        if (!formData.selectedCarrier) errors.push('Wybierz kuriera');
        break;
    }

    return errors;
  }, [formData]);

  const calculateFormCompleteness = useCallback((): number => {
    let completedSteps = 0;
    const totalSteps = 4;

    if (isStepValid(1)) completedSteps++;
    if (isStepValid(2)) completedSteps++;
    if (isStepValid(3)) completedSteps++;
    if (isStepValid(4)) completedSteps++;

    return (completedSteps / totalSteps) * 100;
  }, [formData, isStepValid]);

  return {
    formData,
    updateFormData,
    validateStep,
    resetForm,
    isStepValid,
    getFormErrors,
    calculateFormCompleteness
  };
};