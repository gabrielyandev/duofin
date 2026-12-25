const fs = require('fs');
const path = require('path');

const baseConfig = require('./app.json');

module.exports = () => {
  const envGoogleServices = process.env.GOOGLE_SERVICES_JSON;
  const localGoogleServicesPath = path.join(__dirname, 'google-services.json');
  const hasLocalGoogleServices = fs.existsSync(localGoogleServicesPath);
  const googleServicesFile = envGoogleServices || (hasLocalGoogleServices ? './google-services.json' : undefined);
  const hasGoogleServices = Boolean(googleServicesFile);

  return {
    ...baseConfig.expo,
    android: {
      ...baseConfig.expo.android,
      ...(googleServicesFile ? { googleServicesFile } : {}),
    },
    extra: {
      ...baseConfig.expo.extra,
      fcmConfigured: hasGoogleServices,
    },
  };
};
