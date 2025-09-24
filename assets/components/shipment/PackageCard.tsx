import React from 'react';
import { motion } from 'framer-motion';
import { CheckIcon } from '@heroicons/react/24/solid';

interface PackageType {
  id: string;
  name: string;
  description: string;
  icon: string;
  maxWeight: number;
  maxDimensions: {
    length: number;
    width: number;
    height: number;
  };
  basePrice: number;
}

interface PackageCardProps {
  packageType: PackageType;
  isSelected: boolean;
  onSelect: () => void;
}

const PackageCard: React.FC<PackageCardProps> = ({ packageType, isSelected, onSelect }) => {
  return (
    <motion.div
      initial={{ opacity: 0, scale: 0.95 }}
      animate={{ opacity: 1, scale: 1 }}
      whileHover={{ scale: 1.02 }}
      whileTap={{ scale: 0.98 }}
      className={`
        relative cursor-pointer border-2 rounded-xl p-4 transition-all duration-200
        ${isSelected
          ? 'border-blue-500 bg-blue-50 shadow-md'
          : 'border-gray-200 bg-white hover:border-gray-300 hover:shadow-sm'
        }
      `}
      onClick={onSelect}
    >
      {/* Selection Indicator */}
      {isSelected && (
        <div className="absolute -top-2 -right-2 w-6 h-6 bg-blue-600 rounded-full flex items-center justify-center">
          <CheckIcon className="w-4 h-4 text-white" />
        </div>
      )}

      {/* Package Icon */}
      <div className="flex items-center justify-center mb-3">
        <div className={`
          w-12 h-12 rounded-lg flex items-center justify-center text-2xl
          ${isSelected ? 'bg-blue-600 text-white' : 'bg-gray-100'}
        `}>
          {packageType.icon}
        </div>
      </div>

      {/* Package Info */}
      <div className="text-center">
        <h4 className="font-semibold text-gray-900 mb-1">
          {packageType.name}
        </h4>
        <p className="text-sm text-gray-600 mb-3">
          {packageType.description}
        </p>

        {/* Package Limits */}
        <div className="text-xs text-gray-500 space-y-1 mb-3">
          <div className="flex justify-between">
            <span>Max waga:</span>
            <span className="font-medium">{packageType.maxWeight} kg</span>
          </div>
          <div className="flex justify-between">
            <span>Max wymiary:</span>
            <span className="font-medium">
              {packageType.maxDimensions.length}×{packageType.maxDimensions.width}×{packageType.maxDimensions.height} cm
            </span>
          </div>
        </div>

        {/* Base Price */}
        <div className={`
          px-3 py-2 rounded-lg text-center
          ${isSelected ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-900'}
        `}>
          <div className="text-xs opacity-75">od</div>
          <div className="font-bold">{packageType.basePrice.toFixed(2)} PLN</div>
        </div>
      </div>

      {/* Hover Effects */}
      <div className={`
        absolute inset-0 rounded-xl transition-opacity duration-200
        ${isSelected
          ? 'bg-blue-500 opacity-0'
          : 'bg-gradient-to-r from-blue-500 to-indigo-500 opacity-0 hover:opacity-5'
        }
      `} />
    </motion.div>
  );
};

export default PackageCard;