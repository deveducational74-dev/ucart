document.addEventListener('DOMContentLoaded', function() {
    const messages = [
        "Loading amazing deals...",
        "Preparing your shopping cart...",
        "Setting up secure connection...",
        "Almost ready...",
        "Welcome to UCART!"
    ];
    
    let currentMessage = 0;
    const loadingText = document.querySelector('.loading-text');
    
    const messageInterval = setInterval(() => {
        currentMessage = (currentMessage + 1) % messages.length;
        loadingText.textContent = messages[currentMessage];
    }, 1500);
    
    setTimeout(() => {
        clearInterval(messageInterval);
        showLocationModal();
    }, 3000);
    
    document.querySelector('.redirect-link a').addEventListener('click', function(e) {
        e.preventDefault();
        clearInterval(messageInterval);
        showLocationModal();
    });
    debugger;
});

function showLocationModal() {
    const modal = document.createElement('div');
    modal.className = 'location-modal-overlay';
    modal.innerHTML = `
        <div class="location-modal">
            <div class="location-modal-icon">
                <i class="fas fa-map-marker-alt"></i>
            </div>
            <h2 class="location-modal-title">Enable Location Services</h2>
            <p class="location-modal-description">
                UCART uses your location to provide personalized shopping experiences:
            </p>
            <ul class="location-benefits">
                <li>
                    <i class="fas fa-check-circle"></i>
                    <span>Get deals from nearby sellers</span>
                </li>
                <li>
                    <i class="fas fa-check-circle"></i>
                    <span>See accurate shipping costs and delivery times</span>
                </li>
                <li>
                    <i class="fas fa-check-circle"></i>
                    <span>Discover local products and exclusive offers</span>
                </li>
                <li>
                    <i class="fas fa-check-circle"></i>
                    <span>Weather-based product recommendations</span>
                </li>
            </ul>
            <div class="location-modal-note">
                <i class="fas fa-shield-alt"></i>
                <span>Your location data is secure and never shared with third parties</span>
            </div>
            <div class="location-modal-actions">
                <button class="btn-allow" id="allowLocationBtn">
                    <i class="fas fa-check"></i>
                    Allow Location Access
                </button>
                <button class="btn-skip" id="skipLocationBtn">
                    Continue Without Location
                </button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    setTimeout(() => modal.classList.add('show'), 10);
    
    // Event listeners
    document.getElementById('allowLocationBtn').addEventListener('click', async () => {
        await handleAllowLocation(modal);
    });
    
    document.getElementById('skipLocationBtn').addEventListener('click', () => {
        handleSkipLocation(modal);
    });
}

async function handleAllowLocation(modal) {
    const allowBtn = document.getElementById('allowLocationBtn');
    const originalContent = allowBtn.innerHTML;
    
    // loading state
    allowBtn.disabled = true;
    allowBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Getting Location...';
    
    try {
        const userContext = await getUserContext(); // This now saves to localStorage
        
        if (userContext) {
            // success feedback
            allowBtn.innerHTML = '<i class="fas fa-check"></i> Location Enabled!';
            allowBtn.classList.add('success');
            
            // show location info
            showLocationSuccess(modal, userContext);
            
            // redirect
            setTimeout(() => {
                closeModalAndRedirect(modal);
            }, 2000);
        } else {
            throw new Error('Failed to get location');
        }
    } catch (error) {
        console.error('Location error:', error);
        
        // show error state
        allowBtn.innerHTML = '<i class="fas fa-times"></i> Location Access Denied';
        allowBtn.classList.add('error');
        
        // reset button after 2 seconds
        setTimeout(() => {
            allowBtn.disabled = false;
            allowBtn.innerHTML = originalContent;
            allowBtn.classList.remove('error');
        }, 2000);
        
        // show skip option more prominently
        const skipBtn = document.getElementById('skipLocationBtn');
        skipBtn.classList.add('highlight');
    }
}

// Also update the showLocationSuccess function to use the new structure
function showLocationSuccess(modal, userContext) {
    const locationInfo = document.createElement('div');
    locationInfo.className = 'location-success-info';
    
    const city = userContext.city || userContext.town || userContext.village || 'Unknown';
    const country = userContext.country || 'Unknown';
    const currentTemp = userContext.weather?.current?.temperature;
    const avgTemp = userContext.weather?.average_temperature;
    
    // Use average temperature if available, otherwise current temperature
    const displayTemp = avgTemp !== null ? avgTemp : currentTemp;
    
    locationInfo.innerHTML = `
        <div class="location-detected">
            <i class="fas fa-check-circle"></i>
            <div class="location-details">
                <span class="location-city">${city}, ${country}</span>
                    ${displayTemp !== null ? `
                        <div class="weather-info">
                            <span class="location-weather">
                                <i class="fas fa-temperature-half"></i> 
                                ${displayTemp}°C ${avgTemp !== null ? '<small>(avg)</small>' : ''}
                            </span>

                            ${userContext.weather.current?.condition ? `
                                <span class="weather-condition">
                                    <i class="fas fa-cloud"></i>
                                    ${userContext.weather.current.condition}
                                </span>
                            ` : ''}
                        </div>
                    ` : ''}
            </div>
        </div>
    `;
    
    const modalContent = modal.querySelector('.location-modal');
    modalContent.appendChild(locationInfo);
}

function handleSkipLocation(modal) {
    localStorage.setItem('locationSkipped', 'true');
    closeModalAndRedirect(modal);
}

function calculateAverageTemperature(weather) {
    if (!weather?.current_weather?.temperature) return null;
    
    const currentTemp = weather.current_weather.temperature;
    
    // If we have daily data, calculate a more accurate average
    if (weather.daily && weather.daily.temperature_2m_max && weather.daily.temperature_2m_min) {
        const maxTemps = weather.daily.temperature_2m_max;
        const minTemps = weather.daily.temperature_2m_min;
        
        if (maxTemps.length > 0 && minTemps.length > 0) {
            // Calculate average of current temp and today's max/min
            const todayMax = maxTemps[0];
            const todayMin = minTemps[0];
            
            // Return weighted average (giving more weight to current temp)
            return Math.round((currentTemp * 0.6 + (todayMax + todayMin) / 2 * 0.4) * 10) / 10;
        }
    }
    
    return currentTemp;
}

function closeModalAndRedirect(modal) {
    modal.classList.add('hide');
    setTimeout(() => {
        modal.remove();
        window.location.href = 'public/pages/mainpage.php';
    }, 300);
}

function getUserContext() {
    return new Promise(async (resolve, reject) => {
        try {
            const coords = await getLocation();
            if (coords) {
                const location = await getCity(coords);
                const weather = await getWeather(coords);
                
                // Enhanced user context with structured weather data
                const userContext = { 
                    // Location coordinates
                    ...coords,
                    
                    // Location information
                    ...location, 
                    
                    // Weather information (structured)
                    weather: {
                        current: {
                            temperature: weather?.current_weather?.temperature || null,
                            weather_code: weather?.current_weather?.weathercode || null,
                            condition: getWeatherCondition(weather?.current_weather?.weathercode), // <-- added
                            wind_speed: weather?.current_weather?.windspeed || null,
                            wind_direction: weather?.current_weather?.winddirection || null,
                            time: weather?.current_weather?.time || null
                        },
                        daily: weather?.daily ? {
                            temperature_max: weather.daily.temperature_2m_max || [],
                            temperature_min: weather.daily.temperature_2m_min || [],
                            weather_code: weather.daily.weathercode || [],
                            time: weather.daily.time || []
                        } : null,
                        average_temperature: calculateAverageTemperature(weather)
                    },
                    
                    // Additional metadata
                    timestamp: new Date().toISOString(),
                    location_accessed: true
                };

                console.log('✅ User context retrieved:', userContext);
                
                // Save to localStorage
                localStorage.setItem('userContext', JSON.stringify(userContext));
                console.log('💾 User context saved to localStorage');
                
                resolve(userContext);
            } else {
                reject("Failed to retrieve user location data.");
            }
        } catch (error) {
            console.error('❌ User context error:', error);
            reject(error);
        }
    });
}

function getLocation() {
    return new Promise((resolve, reject) => {
        if (!navigator.geolocation) {
            reject("Geolocation not supported");
            return;
        }

        navigator.geolocation.getCurrentPosition(
            (position) => {
                resolve({
                    latitude: position.coords.latitude,
                    longitude: position.coords.longitude,
                    accuracy: position.coords.accuracy
                });
            },
            (error) => {
                let errorMessage = "Location access denied";
                switch(error.code) {
                    case error.PERMISSION_DENIED:
                        errorMessage = "Location permission denied by user";
                        break;
                    case error.POSITION_UNAVAILABLE:
                        errorMessage = "Location information unavailable";
                        break;
                    case error.TIMEOUT:
                        errorMessage = "Location request timed out";
                        break;
                }
                reject(errorMessage);
            },
            {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0
            }
        );
    });
}

async function getWeather(coords) {
    const request = `https://api.open-meteo.com/v1/forecast?latitude=${coords.latitude}&longitude=${coords.longitude}&current_weather=true&daily=temperature_2m_max,temperature_2m_min,weathercode&forecast_days=7&timezone=auto`.replace(/\s+/g, '');

    try {
        const response = await fetch(request);

        if (!response.ok) {
            throw new Error("Weather API error: " + response.status);
        }

        const data = await response.json();
        return data;

    } catch(err) {
        console.error("Weather API Error:", err.message);
        return null;
    }
}

async function getCity(coords) {
    const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${coords.latitude}&lon=${coords.longitude}&zoom=10&addressdetails=1`.replace(/\s+/g, '');

    try {
        const res = await fetch(url, {
            headers: { "User-Agent": "ucart-shopping-app/1.0" }
        });

        if (!res.ok) {
            throw new Error("Geocoding API error: " + res.status);
        }

        const data = await res.json();
        return data.address;
    } catch(err) {
        console.error("Geocoding API Error:", err.message);
        return null;
    }
}

// Utility function to get current weather info
function getCurrentWeather() {
    const userContext = getUserContextFromStorage();
    if (!userContext || !userContext.weather) return null;
    
    return {
        current_temperature: userContext.weather.current?.temperature,
        average_temperature: userContext.weather.average_temperature,
        weather_code: userContext.weather.current?.weather_code,
        city: userContext.city || userContext.town || userContext.village,
        country: userContext.country,
        timestamp: userContext.timestamp
    };
}

// Map for weather codes
function getWeatherCondition(code) {
    const map = {
        0: "Sunny",
        1: "Mainly Clear",
        2: "Partly Cloudy",
        3: "Cloudy",
        45: "Fog",
        48: "Rime Fog",
        51: "Light Drizzle",
        53: "Moderate Drizzle",
        55: "Heavy Drizzle",
        61: "Light Rain",
        63: "Moderate Rain",
        65: "Heavy Rain",
        71: "Light Snow",
        73: "Moderate Snow",
        75: "Heavy Snow",
        95: "Thunderstorm",
        96: "Thunderstorm (Light Hail)",
        99: "Thunderstorm (Heavy Hail)"
    };

    return map[code] || "Unknown";
}