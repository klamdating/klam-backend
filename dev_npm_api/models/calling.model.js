const { DataTypes } = require('sequelize');

module.exports = (sequelize) => {
  const Calling = sequelize.define(
    "calling",
    {
      id: {
        type: DataTypes.INTEGER(11).UNSIGNED,
        primaryKey: true,
        autoIncrement: true,
      },
	  hostId: {
        type: DataTypes.INTEGER(11).UNSIGNED,
	    	defaultValue: null,
      },
      type: {
			type: DataTypes.STRING,
			allowNull: false,
			validate: {
			  isIn: [['initiate', 'joined', 'end']]
			}
		},
	  callType: {
		type: DataTypes.STRING,
		allowNull: false,
		validate: {
		  isIn: [['voiceCall', 'videoCall', 'missedVideoCall', 'missedVoiceCall']]
		}
	  },
	  hostId: {
		type: DataTypes.UUID, // Assuming User ID is a UUID
		allowNull: false,
		references: {
		  model: 'Users', // Assuming your User model is named 'Users'
		  key: 'id'
		}
	  },
	  joinUserId: {
		type: DataTypes.UUID,
		defaultValue: null,
		references: {
		  model: 'Users',
		  key: 'id'
		}
	  },
	  startTime: {
		type: DataTypes.DATE,
		defaultValue: null
	  },
	  endTime: {
		type: DataTypes.DATE,
		defaultValue: null
	  },
      created_at: {
        type: DataTypes.DATE,
        defaultValue: DataTypes.NOW,
        allowNull: false,
      },
      updated_at: {
        type: DataTypes.DATE,
        defaultValue: DataTypes.NOW,
        allowNull: false,
      },
    },
    {
      engine: "InnoDB",
      charset: "utf8mb4",
      paranoid: true,
      timestamps: false,
    }
  );
  return Calling;
};




