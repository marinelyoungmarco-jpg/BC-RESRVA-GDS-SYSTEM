# Google OAuth Setup Guide

This guide will help you set up real Google OAuth login for BC-RESERVA.

## Step 1: Create Google OAuth Credentials

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Create a new project or select an existing one
3. Enable the **Google+ API**:
   - Go to "APIs & Services" > "Library"
   - Search for "Google+ API" and enable it
4. Create OAuth 2.0 credentials:
   - Go to "APIs & Services" > "Credentials"
   - Click "Create Credentials" > "OAuth client ID"
   - If prompted, configure the OAuth consent screen first:
     - Choose "External" (unless you have a Google Workspace)
     - Fill in the required information (App name, User support email, Developer contact)
     - Add scopes: `email`, `profile`, `openid`
     - Add test users if your app is in testing mode
   - Application type: **Web application**
   - Name: BC-RESERVA (or your preferred name)
   - Authorized redirect URIs: 
     ```
     http://localhost/BC-RESERVA/auth/google_callback.php
     http://yourdomain.com/BC-RESERVA/auth/google_callback.php
     ```
     (Replace `yourdomain.com` with your actual domain)
5. Copy the **Client ID** and **Client Secret**

## Step 2: Configure BC-RESERVA

### Option A: Direct Configuration (Recommended for Testing)

Edit `config/oauth_config.php` and replace:
- `YOUR_GOOGLE_CLIENT_ID_HERE` with your Client ID
- `YOUR_GOOGLE_CLIENT_SECRET_HERE` with your Client Secret

### Option B: Environment Variables (Recommended for Production)

Set these environment variables:
```bash
GOOGLE_CLIENT_ID=your_client_id_here
GOOGLE_CLIENT_SECRET=your_client_secret_here
GOOGLE_REDIRECT_URI=http://yourdomain.com/BC-RESERVA/auth/google_callback.php
```

## Step 3: Test the Login

1. Go to your login page
2. Click "Login with Google"
3. You should be redirected to Google's consent screen
4. After granting permissions, you'll be redirected back and logged in

## Troubleshooting

### Error: "redirect_uri_mismatch"
- Make sure the redirect URI in Google Console exactly matches the one in your config
- Check for trailing slashes, http vs https, and domain name

### Error: "invalid_client"
- Verify your Client ID and Client Secret are correct
- Make sure you copied the entire secret (no spaces or extra characters)

### Error: "access_denied"
- User may have denied permission
- Check OAuth consent screen configuration

### Still using simulated login?
- Check that credentials are set in `config/oauth_config.php`
- Verify the values are not the placeholder text
- Check error logs for more details

## Security Notes

- Never commit your Client Secret to version control
- Use environment variables in production
- Keep your Client Secret secure
- Regularly rotate credentials if compromised

## Support

For Google OAuth issues, refer to:
- [Google OAuth 2.0 Documentation](https://developers.google.com/identity/protocols/oauth2)
- [Google Cloud Console](https://console.cloud.google.com/)
