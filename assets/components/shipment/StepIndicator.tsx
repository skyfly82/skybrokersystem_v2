import React from 'react';
import { CheckIcon } from '@heroicons/react/24/solid';

interface Step {
  id: number;
  title: string;
  description: string;
}

interface StepIndicatorProps {
  steps: Step[];
  currentStep: number;
  onStepClick?: (stepNumber: number) => void;
}

const StepIndicator: React.FC<StepIndicatorProps> = ({ steps, currentStep, onStepClick }) => {
  const isStepCompleted = (stepNumber: number) => stepNumber < currentStep;
  const isStepCurrent = (stepNumber: number) => stepNumber === currentStep;
  const isStepClickable = (stepNumber: number) => stepNumber <= currentStep;

  return (
    <div className="w-full">
      <div className="flex items-center justify-between">
        {steps.map((step, index) => (
          <div key={step.id} className="flex items-center">
            {/* Step Circle */}
            <div className="relative flex flex-col items-center">
              <button
                onClick={() => isStepClickable(step.id) && onStepClick?.(step.id)}
                disabled={!isStepClickable(step.id)}
                className={`
                  w-12 h-12 rounded-full flex items-center justify-center border-2 transition-all duration-200
                  ${isStepCompleted(step.id)
                    ? 'bg-green-600 border-green-600 text-white'
                    : isStepCurrent(step.id)
                    ? 'bg-blue-600 border-blue-600 text-white'
                    : 'bg-white border-gray-300 text-gray-500'
                  }
                  ${isStepClickable(step.id) ? 'cursor-pointer hover:scale-105' : 'cursor-not-allowed'}
                `}
              >
                {isStepCompleted(step.id) ? (
                  <CheckIcon className="w-6 h-6" />
                ) : (
                  <span className="text-sm font-semibold">{step.id}</span>
                )}
              </button>

              {/* Step Info */}
              <div className="mt-3 text-center min-w-0 flex-1">
                <h3 className={`
                  text-sm font-medium truncate
                  ${isStepCurrent(step.id) ? 'text-blue-600' : 'text-gray-900'}
                `}>
                  {step.title}
                </h3>
                <p className="text-xs text-gray-500 mt-1 leading-tight">
                  {step.description}
                </p>
              </div>
            </div>

            {/* Connector Line */}
            {index < steps.length - 1 && (
              <div className="flex-1 mx-4 mb-8">
                <div className={`
                  h-0.5 transition-colors duration-200
                  ${isStepCompleted(step.id + 1) || isStepCurrent(step.id + 1)
                    ? 'bg-blue-600'
                    : 'bg-gray-300'
                  }
                `} />
              </div>
            )}
          </div>
        ))}
      </div>

      {/* Progress Bar */}
      <div className="mt-8 bg-gray-200 rounded-full h-2">
        <div
          className="bg-blue-600 h-2 rounded-full transition-all duration-300 ease-out"
          style={{
            width: `${((currentStep - 1) / (steps.length - 1)) * 100}%`
          }}
        />
      </div>

      {/* Current Step Info */}
      <div className="mt-4 text-center">
        <p className="text-sm text-gray-600">
          Krok {currentStep} z {steps.length}: {steps.find(s => s.id === currentStep)?.title}
        </p>
      </div>
    </div>
  );
};

export default StepIndicator;